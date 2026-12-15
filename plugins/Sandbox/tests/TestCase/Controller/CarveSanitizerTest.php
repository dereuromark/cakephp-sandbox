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

}
