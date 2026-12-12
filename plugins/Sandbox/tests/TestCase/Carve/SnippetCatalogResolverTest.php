<?php
declare(strict_types=1);

namespace Sandbox\Test\TestCase\Carve;

use Cake\Core\Configure;
use Cake\TestSuite\TestCase;
use MarkupCarve\Carve\Include\IncludeFailure;
use MarkupCarve\Carve\Include\IncludeRequest;
use Sandbox\Carve\SnippetCatalogResolver;

/**
 * Sandbox\Carve\SnippetCatalogResolver Test Case
 */
class SnippetCatalogResolverTest extends TestCase {

	/**
	 * @return void
	 */
	public function testRejectsUnsafePaths(): void {
		/** @var array<string, array{title: string, source: string}> $snippets */
		$snippets = Configure::read('CarveSnippets', []);
		$resolver = new SnippetCatalogResolver($snippets);
		foreach ([
			"library/file\0.crv",
			'library\\intro.crv',
			'library/http:example.crv',
			'library/../../config/app.php',
		] as $path) {
			$result = $resolver->resolve(new IncludeRequest($path, 4096, from: 'library/chapter.crv'));
			$this->assertSame(IncludeFailure::OutsideRoot, $result->failure, $path);
		}
	}

	/**
	 * @return void
	 */
	public function testResolvesRelativeToIncludingSnippet(): void {
		/** @var array<string, array{title: string, source: string}> $snippets */
		$snippets = Configure::read('CarveSnippets', []);
		$resolver = new SnippetCatalogResolver($snippets);

		$result = $resolver->resolve(new IncludeRequest('sign-off.crv', 4096, from: 'library/chapter.crv'));
		$this->assertSame('library/sign-off.crv', $result->id);
		$this->assertSame($snippets['library/sign-off.crv']['source'], $result->text);

		$missing = $resolver->resolve(new IncludeRequest('library/none.crv', 4096));
		$this->assertSame(IncludeFailure::NotFound, $missing->failure);
	}

}
