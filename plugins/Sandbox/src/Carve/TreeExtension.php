<?php

declare(strict_types=1);

namespace Sandbox\Carve;

use MarkupCarve\Carve\Ast\Enum\BlockExtensionForm;
use MarkupCarve\Carve\Ast\Node;
use MarkupCarve\Carve\Ast\Node\BlockExtension;
use MarkupCarve\Carve\Ast\Node\Div;
use MarkupCarve\Carve\Ast\Node\ListItem;
use MarkupCarve\Carve\Ast\Node\ListNode;
use MarkupCarve\Carve\Ast\Node\Paragraph;
use MarkupCarve\Carve\Ast\Value\JsonValue;
use MarkupCarve\Carve\Ast\Value\NodeSlots;
use MarkupCarve\Carve\Extension\AttributeMode;
use MarkupCarve\Carve\Extension\Claim;
use MarkupCarve\Carve\Extension\ExtensionDefinition;
use MarkupCarve\Carve\Extension\ExtensionProvider;
use MarkupCarve\Carve\Extension\Matcher;
use MarkupCarve\Carve\Extension\Output\Attribute;
use MarkupCarve\Carve\Extension\Output\Element;
use MarkupCarve\Carve\Extension\RenderHost;
use MarkupCarve\Carve\Option\RenderMode;

class TreeExtension implements ExtensionProvider {

	/**
     * @var string
     */
	public const NAME = 'sandbox.tree';

	/**
     * @var string
     */
	public const KIND = 'tree';

	/**
     * @var string
     */
	public const CLASS_COLLAPSIBLE = 'collapsible';

	/**
     * @var string
     */
	public const CLASS_COLLAPSED = 'collapsed';

	/**
	 * @return array<\MarkupCarve\Carve\Extension\ExtensionDefinition>
	 */
	public function definitions(): array {
		$render = fn (Node $node, RenderHost $host): Element => $this->render($node, $host);

		return [new ExtensionDefinition(
			static::NAME,
			'1',
			['body'],
			matcher: new Matcher(BlockExtensionForm::Div, static::KIND),
			transform: function (Claim $claim): ?BlockExtension {
				$div = $claim->typedNode();
				if (!$div instanceof Div || !in_array(static::CLASS_COLLAPSIBLE, $div->attrs->classes ?? [], true)
					|| $this->findList($div->children) === null) {
					return null;
				}

				return new BlockExtension(
					[],
					static::NAME,
					[$div],
					'1',
					props: new JsonValue(json_encode(['open' => !in_array(static::CLASS_COLLAPSED, $div->attrs->classes ?? [], true)], JSON_THROW_ON_ERROR)),
					slots: new NodeSlots(['body' => array_values(array_filter($div->children, static fn ($child): bool => $child instanceof Node))]),
					attrs: $div->attrs,
				);
			},
			renderer: $render,
			buildTimeRenderer: $render,
		),
		];
	}

	protected function render(Node $node, RenderHost $host): Element {
		if (!$node instanceof BlockExtension) {
			return new Element('div');
		}
		$list = $this->findList($node->slots?->items['body'] ?? []);
		if ($list === null) {
			return new Element('div');
		}
		$props = json_decode($node->props->json ?? '{}', true);
		$open = ($props['open'] ?? true) || $host->mode === RenderMode::Static;

		$id = null;
		$data = [];
		foreach ($host->attributes($node, AttributeMode::Block) as $attribute) {
			if ($attribute->name === 'id') {
				$id = $attribute;
			} elseif (preg_match('/^data-[a-z0-9-]+$/', $attribute->name) === 1) {
				$data[] = $attribute;
			}
		}
		$classes = array_values(array_unique([static::KIND, ...($node->attrs->classes ?? [])]));
		$attributes = $id === null ? [] : [$id];
		$attributes[] = new Attribute('class', implode(' ', $classes));
		array_push($attributes, ...$data);

		return new Element('div', $attributes, [$this->renderList($list, $host, $open)]);
	}

	/** @param array<\MarkupCarve\Carve\Ast\BlockContent|\MarkupCarve\Carve\Ast\Node> $children */
	protected function findList(array $children): ?ListNode {
		foreach ($children as $child) {
			if ($child instanceof ListNode) {
				return $child;
			}
		}

		return null;
	}

	protected function renderList(ListNode $list, RenderHost $host, bool $open): Element {
		$items = [];
		foreach ($list->children as $item) {
			if ($item instanceof ListItem) {
				$items[] = $this->renderItem($item, $host, $open);
			}
		}

		return new Element('ul', [], $items);
	}

	protected function renderItem(ListItem $item, RenderHost $host, bool $open): Element {
		$label = [];
		foreach ($item->children as $child) {
			if ($child instanceof Paragraph) {
				$label = [$host->inlines($child->children)];

				break;
			}
		}
		$sublist = $this->findList($item->children);
		if ($sublist === null) {
			return new Element('li', [], $label);
		}

		return new Element('li', [], [new Element('details', $open ? [new Attribute('open', true)] : [], [
			new Element('summary', [], $label),
			$this->renderList($sublist, $host, $open),
		]),
		]);
	}

}
