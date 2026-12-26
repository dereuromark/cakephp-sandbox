<?php

use App\Healthcheck\Check\Tools\GraphvizCheck;
use Cake\Cache\Engine\RedisEngine;
use Cake\Core\Configure;
use Cake\Event\EventInterface;
use Cake\Utility\Text;
use CakephpFixtureFactories\TestSuite\FactoryTransactionStrategy;
use Favorites\View\Helper\FavoritesHelper;
use IdeHelper\Annotator\EntityAnnotator;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;
use Pdo\Mysql;
use PhpCollective\Infrastructure\Storage\Factories\LocalFactory;
use PhpCollective\Infrastructure\Storage\FileStorage;
use PhpCollective\Infrastructure\Storage\PathBuilder\PathBuilder;
use PhpCollective\Infrastructure\Storage\Processor\Image\ImageProcessor;
use PhpCollective\Infrastructure\Storage\Processor\Image\ImageVariantCollection;
use PhpCollective\Infrastructure\Storage\StorageAdapterFactory;
use PhpCollective\Infrastructure\Storage\StorageService;
use PhpCollective\Infrastructure\Storage\Utility\FilenameSanitizer;
use Sandbox\FileStorage\Processor\PdfThumbnailProcessor;
use Sandbox\FileStorage\Processor\UnifiedFileProcessor;
use Setup\Healthcheck\Check\Environment\PhpUploadLimitCheck;
use Setup\Healthcheck\Check\Environment\PhpVersionCheck;
use Setup\Healthcheck\HealthcheckCollector;
use Shim\Annotator\EntityAnnotator as ShimEntityAnnotator;
use Templating\Generator\Task\IconRenderTask;
use Templating\View\Icon\BootstrapIcon;
use Templating\View\Icon\FeatherIcon;
use Templating\View\Icon\FontAwesome6Icon;
use Templating\View\Icon\MaterialIcon;
use Tools\Error\ErrorLogger;
use Tools\Mailer\Mailer;

$debug = false;
if (env('HTTP_HOST') === 'localhost' || env('HTTP_HOST') === 'sandbox.local') {
	$debug = true;
}

$config = [
	'debug' => filter_var(env('DEBUG', $debug), FILTER_VALIDATE_BOOLEAN),

	'Security' => [
		'salt' => '0ebcb009bb3f8ebe43a4addc3fc1c1f310c50520',
	],

	'TestSuite' => [
		'fixtureStrategy' => FactoryTransactionStrategy::class,
	],

	'Error' => [
		'logger' => ErrorLogger::class,
	],

	'Cache' => [
		'session' => [
			'className' => RedisEngine::class,
			'host' => env('REDIS_HOST', '127.0.0.1'),
			'database' => 4,
			'prefix' => 'sandbox_session_',
			'duration' => '+1 week',
		],
	],

	'Log' => [
		'debug' => [
			//'className' => 'File',
			'className' => 'DatabaseLog.Database',
			'scopes' => null,
		],
		'error' => [
			//'className' => 'File',
			'className' => 'DatabaseLog.Database',
			'scopes' => null,
		],
		'404' => [
			//'className' => 'File',
			'className' => 'DatabaseLog.Database',
			'file' => '404',
			'levels' => ['error'],
			'scopes' => ['404'],
		],
	],

	'Datasources' => [
		'default' => [
			'host' => env('DB_HOST', '127.0.0.1'),
			'username' => env('DB_USER', 'root'),
			'password' => env('DB_PASSWORD', ''),
			'database' => env('DB_DATABASE', 'sandbox_local'), // Set in your app_local.php
			'quoteIdentifiers' => true,
			'url' => env('DB_URL') ?: null,
			'flags' => [],
		],

		/**
		 * The test connection is used during the test suite.
		 */
		'test' => [
			'host' => env('DB_HOST', '127.0.0.1'),
			'username' => env('DB_USER', 'root'),
			'password' => env('DB_PASSWORD', ''),
			'database' => 'test', // Set in your app_local.php
			'quoteIdentifiers' => true,
			'url' => env('DB_URL') ?: null,
			'flags' => [],
		],
	],

	'Session' => [
		'defaults' => 'cache',
		'handler' => [
			'config' => 'session',
		],
		'timeout' => 60000,
		'ini' => [
			'session.cookie_lifetime' => WEEK,
		],
	],

	'DatabaseLog' => [
		'adminAccess' => function (): bool {
			return true;
		},
		'adminBackUrl' => ['plugin' => false, 'prefix' => 'Admin', 'controller' => 'Overview', 'action' => 'index'],
		'disableAutoTable' => true,
		'datasource' => 'default',
		'limit' => 99999,
		'maxLength' => '-1 month',
		'monitor' => [
			'cli-error',
			'cli-warning',
			'error',
			'warning',
			'notice',
		],
		'monitorCallback' => function (EventInterface $event) {
			/** @var \DatabaseLog\Model\Table\DatabaseLogsTable $logsTable */
			$logsTable = $event->getSubject();

			/* @var \DatabaseLog\Model\Entity\DatabaseLog[] $logs */
			$logs = $event->getData('logs');

			$content = '';
			foreach ($logs as $log) {
				$content .= $logsTable->format($log);
			}

			$mailer = new Mailer();
			$mailer->setTo(Configure::read('Config.adminEmail'));
			$subject = count($logs) . ' new error log entries';
			$mailer->setSubject($subject);
			$mailer->deliver($content);
		},
	],

	'Migrations' => [
		'legacyTables' => false,
		'unsigned_primary_keys' => true,
		'unsigned_ints' => true,
		'column_null_default' => true,
	],

	'Feedback' => [
		'stores' => [],
		'returnlink' => true,
		'enableacceptterms' => true,
		'enablecopybyemail' => false,
		'termstext' => true,
		'configuration' => [
			'Filesystem' => [
				'location' => ROOT . DS . 'tmp' . DS . 'feedback' . DS,
			],
		],
	],

	'Config' => [
		'adminEmail' => null, // Set in your app_local.php
	],

	'Role' => [
		'user' => 4,
		'admin' => 1,
		'mod' => 3,
	],

	'App' => [
		'container' => 'cake',
		'monitorHeaders' => 1,
		'defaultOutputTimezone' => 'Europe/Berlin',
		'stats' => false,
	],

	'CakeDto' => [
		'strictTypes' => false,
		'adminAccess' => function (): bool {
			return true;
		},
	],

	'DebugKit' => [
		'safeTld' => ['site'],
		'ignoreAuthorization' => true,
		'maxDepth' => 8,
		'panels' => [
			'DebugKit.Packages' => false,
			'DebugKit.Mail' => false,
			'TinyAuth.Auth' => true,
			'Setup.L10n' => true,
		],
	],

	'Setup' => [
		'Healthcheck' => [
			'checks' => [
				PhpUploadLimitCheck::class => [
					'min' => 16,
				],
				PhpVersionCheck::class => [
					'failOnHigher' => 'major',
				],
				GraphvizCheck::class => [],
			] + HealthcheckCollector::defaultChecks(),
		],
	],

	'FormConfig' => [
		'novalidate' => true,
		/*
		'templates' => [
			'dateWidget' => '{{day}}{{month}}{{year}}{{hour}}{{minute}}{{second}}{{meridian}}',
		],
		*/
		'align' => 'horizontal',
	],

	'Icon' => [
		'sets' => [
			'fa6' => [
				'class' => FontAwesome6Icon::class,
				'path' => WWW_ROOT . 'assets/@fortawesome/fontawesome-free/metadata/icon-families.json',
			],
			'bs' => [
				'class' => BootstrapIcon::class,
				'path' => WWW_ROOT . 'assets/bootstrap-icons/font/bootstrap-icons.json',
			],
			'material' => [
				'class' => MaterialIcon::class,
				'path' => WWW_ROOT . 'assets/material-symbols/index.d.ts',
				'namespace' => 'material-symbols-outlined',
			],
			'feather' => [
				'class' => FeatherIcon::class,
				'path' => WWW_ROOT . 'assets/feather-icons/dist/icons.json',
				'svgPath' => true,
			],
		],
		'map' => [
			'add' => 'fa6:plus',
			'view' => 'fa6:eye',
			'delete' => 'fa6:xmark',
			'yes' => 'fa6:check',
			'no' => 'fa6:xmark',
			'see' => 'fa6:eye',
			'details' => 'fa6:chevron-right',
			'admin' => 'fa6:shield',
			'login' => 'fa6:right-to-bracket',
			'logout' => 'fa6:right-from-bracket',
			'translate' => 'fa6:language',
			'prev' => 'fa6:arrow-left',
			'next' => 'fa6:arrow-right',
			'chart-bar' => 'fa6:chart-column',
			'pro' => 'fa6:thumbs-up',
			'contra' => 'fa6:thumbs-down',
		],
		'checkExistence' => true,
	],

	'CacheConfig' => [
		'check' => null,
		'engine' => 'default',
	],

	'EmailTransport' => [
		'default' => [
			'className' => 'Smtp',
			'tls' => true,
			'port' => 587,
		],
	],

	'Email' => [
		'default' => [
			'from' => null,
		],
	],

	'IdeHelper' => [
		'plugins' => [
			'Ratings',
			'Tags',
			'Meta',
		],
		'arrayAsGenerics' => true,
		'objectAsGenerics' => true,
		'genericsInParam' => true,
		'tableEntityQuery' => true,
		'concreteEntitiesInParam' => 'strict',
		'codeCompletionPath' => ROOT . DS . '.phpstorm.meta.php' . DS,
		'templateCollectionObject' => 'iterable',
		'annotators' => [
			EntityAnnotator::class => ShimEntityAnnotator::class,
		],
		'generatorTasks' => [
			IconRenderTask::class,
		],
		'classAnnotatorTasks' => [],
		'illuminatorTasks' => [],
		'includedPlugins' => [
			'Sandbox',
			'AuthSandbox',
			'StateMachineSandbox',
			'WorkflowSandbox',
			'MenuSandbox',
		],
		'typeMap' => [],
	],

	'Highlighter' => [
		'highlighter' => 'Markup\Highlighter\JsHighlighter',
	],

	'Queue' => [
		'adminAccess' => function (): bool {
			return true;
		},
		'adminBackUrl' => ['plugin' => false, 'prefix' => 'Admin', 'controller' => 'Overview', 'action' => 'index'],
		'sleeptime' => 5,
		'gcprob' => 10,
		'maxworkers' => 2,
		// seconds of running time after which the worker will terminate (0 = unlimited)
		'workerLifetime' => 60,
		// PHP timeout for a single job execution
		'workerPhpTimeout' => 120,
		// time (in seconds) after which a job is requeued if the worker doesn't report back
		'defaultRequeueTimeout' => 130,
		// number of retries if a job fails or times out.
		'defaultworkerretries' => 1,
		// instruct a Workerprocess quit when there are no more tasks for it to execute (true = exit, false = keep running)
		'exitwhennothingtodo' => false,
		// minimum time (in seconds) which a task remains in the database before being cleaned up.
		'cleanuptimeout' => 2592000, // 30 days
	],

	'QueueScheduler' => [
		'adminAccess' => function (): bool {
			return true;
		},
		'adminBackUrl' => ['plugin' => false, 'prefix' => 'Admin', 'controller' => 'Overview', 'action' => 'index'],
		'allowRaw' => true, // By default, this is only enabled in debug mode for security reasons.
	],

	'Shim' => [
		'deprecations' => true,
		'deprecationType' => E_USER_NOTICE,
	],

	'Captcha' => [
		'adminAccess' => function (): bool {
			return true;
		},
		'adminBackUrl' => ['plugin' => false, 'prefix' => 'Admin', 'controller' => 'Overview', 'action' => 'index'],
		'maxPerUser' => 5,
	],

	'Geocoder' => [
		'apiKey' => '',
	],

	'Geo' => [
		'spatial' => true,
	],

	'GoogleMap' => [
		'key' => '',
	],

	'Favorites' => [
		'adminAccess' => function (): bool {
			return true;
		},
		'models' => [
			'StarPosts' => 'Sandbox.SandboxPosts',
			'LikePosts' => 'Sandbox.SandboxPosts',
			'FavoritePosts' => 'Sandbox.SandboxPosts',
		],
		'userModelClass' => 'Sandbox.SandboxUsers',
		'icons' => FavoritesHelper::ICONS_GITHUB,
	],

	'Comments' => [
		'adminAccess' => function (): bool {
			return true;
		},
		'allowAnonymous' => true,
	],

	'Translate' => [
		'adminAccess' => function (): bool {
			return true;
		},
		'adminBackUrl' => ['plugin' => false, 'prefix' => 'Admin', 'controller' => 'Overview', 'action' => 'index'],
	],

	'Workflow' => [
		'adminAccess' => function (): bool {
			return true;
		},
		'adminBackUrl' => ['plugin' => false, 'prefix' => 'Admin', 'controller' => 'Overview', 'action' => 'index'],
	],

	'Tags' => [
		'adminBackUrl' => ['plugin' => false, 'prefix' => 'Admin', 'controller' => 'Overview', 'action' => 'index'],
	],

	'Bouncer' => [
		'adminAccess' => function (): bool {
			return true;
		},
		'adminBackUrl' => ['plugin' => false, 'prefix' => 'Admin', 'controller' => 'Overview', 'action' => 'index'],
	],

	'AuditStash' => [
		'adminAccess' => function (): bool {
			return true;
		},
		'adminBackUrl' => ['plugin' => false, 'prefix' => 'Admin', 'controller' => 'Overview', 'action' => 'index'],
		'coverage' => [
			'hidePlugins' => [
				'DatabaseLog',
				'Feedback',
				'Queue',
				'Captcha',
				'Workflow',
				'Geo',
				'QueueScheduler',
			],
		],
	],

	'FileStorage' => (function() {
		if (!defined('UPLOADS_DIR')) {
			define('UPLOADS_DIR', WWW_ROOT . 'files' . DS . 'uploads' . DS);
		}

		// Storage setup
		$storageFactory = new StorageAdapterFactory();
		$storageService = new StorageService(
			$storageFactory,
		);
		$storageService->addAdapterConfig(
			'Local',
			LocalFactory::class,
			[
				'root' => UPLOADS_DIR,
			],
		);

		$pathBuilder = new PathBuilder([
			'pathTemplate' => '{model}{ds}{collection}{ds}{randomPath}{ds}{id}{ds}{filename}.{extension}',
			'variantPathTemplate' => '{model}{ds}{collection}{ds}{randomPath}{ds}{id}{ds}{filename}.{hashedVariant}.{extension}',
			'randomPathLevels' => 1,
			'sanitizer' => new FilenameSanitizer([
				'urlSafe' => true,
				'removeUriReservedChars' => true,
				'maxLength' => 190,
			]),
		]);
		$fileStorage = new FileStorage(
			$storageService,
			$pathBuilder,
		);

		// Image Manager and Processor
		$imageManager = new ImageManager(new GdDriver());
		$imageProcessor = new ImageProcessor(
			$fileStorage,
			$pathBuilder,
			$imageManager,
		);

		// PDF thumbnail processor
		$pdfProcessor = new PdfThumbnailProcessor($imageProcessor);

		// Unified processor - handles both images and PDFs
		$unifiedProcessor = new UnifiedFileProcessor(
			$imageProcessor,
			$pdfProcessor,
		);

		// Configure image variants for different collections
		$imageVariants = ImageVariantCollection::create();
		$imageVariants->addNew('thumbnail')
			->cover(150, 150) // zoom-crop to fill entire 150x150
			->optimize();
		$imageVariants->addNew('medium')
			->resize(400, 400)
			->optimize();
		$imageVariants->addNew('large')
			->resize(800, 800)
			->optimize();

		// Configure PDF preview variants (same as images)
		$pdfVariants = ImageVariantCollection::create();
		$pdfVariants->addNew('thumbnail')
			->cover(150, 150)
			->optimize();
		$pdfVariants->addNew('medium')
			->resize(400, 400)
			->optimize();
		$pdfVariants->addNew('large')
			->resize(800, 800)
			->optimize();

		// Square crop variants
		$squareVariants = ImageVariantCollection::create();
		$squareVariants->addNew('thumb_square')
			->cover(150, 150)
			->optimize();
		$squareVariants->addNew('medium_square')
			->cover(300, 300)
			->optimize();

		return [
			'adminAccess' => function (): bool {
				return true;
			},
			'adminBackUrl' => ['plugin' => false, 'prefix' => 'Admin', 'controller' => 'Overview', 'action' => 'index'],
			'pathPrefix' => 'files/uploads/',
			'resumable' => [
				'authorizer' => static function (string $action, array $upload, array $context): array|false {
					if (!Configure::read('debug') || ($upload['model'] ?? null) !== 'FileStorage' || ($upload['collection'] ?? null) !== 'large') {
						return false;
					}
					if ($action === 'consume') {
						$userId = $context['userId'] ?? null;
					} else {
						// A random per-session owner, so the session id itself never lands in the database.
						/** @var \Cake\Http\ServerRequest $request */
						$request = $context['request'];
						$session = $request->getSession();
						$userId = $session->read('FileStorageDemo.uploadOwner');
						if (!$userId) {
							$userId = Text::uuid();
							$session->write('FileStorageDemo.uploadOwner', $userId);
						}
					}

					return is_string($userId) && $userId !== '' ? ['userId' => $userId] : false;
				},
				'maxSize' => 1024 ** 3,
				'maxSessions' => 3,
				'maxBytesPerOwner' => 2 * 1024 ** 3,
				'maxReservedBytes' => 5 * 1024 ** 3,
				'minFreeBytes' => 1024 ** 3,
				'expires' => 3600,
				'completedExpires' => 3600,
			],
			'deduplicate' => [
				'collections' => ['FileStorage' => ['documents' => true, 'large' => true]],
				// Session scoped, demo only.
				'attachAuthorizer' => static function (string $hash, array $data, array $context): bool {
					return in_array($hash, $context['ownedHashes'] ?? [], true);
				},
				'gracePeriod' => 60, // 60 seconds is for the demo.
				'root' => 'blobs',
			],
			// Image variants configuration per model/collection
			// Model name is the Table alias (FileStorage), not the custom model field value
			'imageVariants' => [
				'FileStorage' => [
					'images' => $imageVariants->toArray(),
					'pdfs' => $pdfVariants->toArray(), // PDF preview variants
					'general' => [], // No variants for general files
					'documents' => [],
				],
			],
			'behaviorConfig' => [
				'fileStorage' => $fileStorage,
				'fileProcessor' => $unifiedProcessor,
				'fileValidator' => null,
			],
		];
	})(),
];

if (str_contains((string)getenv('DB_URL'), 'mysql')) {
	$config['Datasources']['default']['flags'][Mysql::ATTR_INIT_COMMAND] = "SET sql_mode=(SELECT REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY', ''))";
	$config['Datasources']['test']['flags'][Mysql::ATTR_INIT_COMMAND] = "SET sql_mode=(SELECT REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY', ''))";
}

return $config;
