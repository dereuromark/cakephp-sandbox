<?php
declare(strict_types=1);

namespace Sandbox\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class CarveSanitizerTest extends TestCase {

	use IntegrationTestTrait;

	/**
	 * @return void
	 */
	public function testTableSourceLines(): void {
		$this->post(['plugin' => 'Sandbox', 'controller' => 'Carve', 'action' => 'convert'], [
			'carve' => "{footer-rows=1}\n|= Item |\n| Tea |\n| Total |\n",
		]);
		$this->assertResponseCode(200);
		$html = json_decode((string)$this->_response->getBody(), true)['html'];
		foreach (['thead' => 2, 'tbody' => 3, 'tfoot' => 4] as $tag => $line) {
			$this->assertStringContainsString('<' . $tag . ' data-source-line="' . $line . '">', $html);
			$this->assertStringContainsString('<tr data-source-line="' . $line . '">', $html);
		}
	}

	/**
	 * @return array<string, array{string, string, list<string>}>
	 */
	public static function generatedAttributeProvider(): array {
		return [
			'diagram' => [
				'mermaid',
				"```mermaid\ngraph TD\n```\n",
				['role="img"', 'aria-label="mermaid"'],
			],
			'tabs' => [
				'tabs_aria',
				":::: tabs\n::: tab \"One\"\nA\n:::\n::: tab \"Two\"\nB\n:::\n::::\n",
				['aria-label="Tabs"', '<button type="button"', 'tabindex="-1"'],
			],
			'wiki' => ['wikilinks', ':wiki[Getting Started]', ['data-wikilink="Getting Started"']],
			'citation' => [
				'citations',
				":cite[book]{mode=author-in-text}\n\n::: references\n:: book\n: Source\n:::\n",
				['data-cite-mode="integral"', 'data-cite-key="book"'],
			],
			'callout' => [
				'code_callouts',
				"```php\nrun(); <1>\n```\n\n<1> Run it.\n",
				['data-callout="1"'],
			],
			'revisions' => [
				'',
				'{-old-}{author=Ann}{+new+}{author=Ben}{# check #}{author=Cal datetime=2026-11-20T10:00Z}',
				['<del data-author="Ann"', '<ins data-author="Ben"', 'data-author="Cal"', 'data-datetime="2026-11-20T10:00Z"'],
			],
		];
	}

	/**
	 * @param string $extension
	 * @param string $source
	 * @param list<string> $attributes
	 *
	 * @return void
	 */
	#[DataProvider('generatedAttributeProvider')]
	public function testGeneratedAttributes(string $extension, string $source, array $attributes): void {
		$this->post(['plugin' => 'Sandbox', 'controller' => 'Carve', 'action' => 'convertWithExtensions'], [
			'carve' => $source . "\n\n[Extra]{data-extra=unrelated}",
			'extensions' => $extension === '' ? [] : [$extension],
		]);
		$this->assertResponseCode(200);
		$html = json_decode((string)$this->_response->getBody(), true)['html'];
		foreach ($attributes as $attribute) {
			$this->assertStringContainsString($attribute, $html);
		}
		$this->assertStringNotContainsString('data-extra', $html);
	}

	/**
	 * Engine-emitted pairs from the carve corpus: the `{:de}` language sugar on
	 * every block and inline host (its `{:}` reset included), and the revision `datetime` on ins/del.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function engineAttributeProvider(): array {
		return [
			'admonition' => ["{:de}\n::: note\nn\n:::", '<aside class="admonition note" lang="de"'],
			'div' => ["{:de}\n::: x\na\n:::", '<div class="x" lang="de"'],
			'section heading' => ["{:de}\n# H", '<h1 lang="de"'],
			'language reset' => ["{:de}\n::: note\n*Name*{:}\n:::", '<strong lang="">Name</strong>'],
			'long primary subtag' => ['[a]{:abcdefgh}', '<span lang="abcdefgh">a</span>'],
			'semantic reset' => ["{:de}\n::: note\n[Name]{samp :} [x]{var :} [now]{time=2026-01-01 :}\n:::", '<samp lang="">Name</samp> <var lang="">x</var> <time datetime="2026-01-01" lang="">now</time>'],
			'quotation' => ["{:de}\n::: note\n[Hello]{q :en}\n:::", '<q lang="en">Hello</q>'],
			'span reset' => ["{:de}\n> Der Titel ist [unbekannt]{:}.", '<span lang="">unbekannt</span>'],
			'heading' => ["{:de}\n## H\n", '<h2 lang="de"'],
			'list' => ["{:de}\n- a", '<ul lang="de"'],
			'ordered list' => ["{:de}\n1. a", '<ol lang="de"'],
			'table' => ["{:de}\n|= a |\n| b |", '<table lang="de"'],
			'code block' => ["{:de}\n```\nx\n```", '<pre lang="de"'],
			'figure' => ["{:de}\n```php\nx\n```\n^ cap", '<figure lang="de"'],
			'rule' => ["{:de}\n***", '<hr lang="de"'],
			'link' => ['[a](https://example.org){:de}', 'lang="de"'],
			'strong' => ['*a*{:de}', '<strong lang="de">'],
			'code' => ['`c`{:de}', '<code lang="de">'],
			'del' => ['{-10-}{datetime=2026-11-20T10:00Z}', '<del datetime="2026-11-20T10:00Z">'],
			'ins' => ['{+12+}{author=Ann datetime=2026-11-20T10:00Z}', 'datetime="2026-11-20T10:00Z"'],
		];
	}

	/**
	 * @param string $source
	 * @param string $expected
	 *
	 * @return void
	 */
	#[DataProvider('engineAttributeProvider')]
	public function testEngineAttributesSurviveSanitizing(string $source, string $expected): void {
		$this->post(['plugin' => 'Sandbox', 'controller' => 'Carve', 'action' => 'convert'], [
			'carve' => $source,
		]);
		$this->assertResponseCode(200);
		$html = json_decode((string)$this->_response->getBody(), true)['html'];
		$this->assertStringContainsString($expected, $html);
	}

}
