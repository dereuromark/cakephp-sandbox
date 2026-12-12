<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, array<string, mixed>> $examples
 */

// Factory calls for the usage snippets where the example name is not the full call.
$factoryCalls = [
	'default_attributes' => "Transforms::defaultAttributes(new DefaultAttributes(NodeType::Image, new Attributes(keyValues: [['loading', 'lazy']])))",
	'smart_quotes' => "SmartQuotes::bundle('de')",
	'heading_level_shift' => "['headingShift' => 1] (core option)",
	'vega_lite' => "FencedRender::bundle(language: 'vega-lite', cssClass: 'vega-lite', contentMode: FenceContent::Text)",
	'chart' => "FencedRender::bundle(language: 'chart', cssClass: 'chart', contentMode: FenceContent::Text)",
	'tab_normalize' => 'Transforms::tabNormalize(4)',
	'color_swatch' => 'ColorSwatch::bundle(tint: true)',
];
// Bundles whose document transforms must run through renderWithDocumentTransforms().
$transformBundles = ['default_attributes', 'tab_normalize', 'code_callouts', 'glossary', 'index', 'citations'];
$coreRender = <<<'PHP'
use MarkupCarve\Carve\Carve;
use MarkupCarve\Carve\Options;
use MarkupCarve\Carve\Option\Social;

// Core syntax: no extension needed.
$html = Carve::render($source);
PHP;
$coreSnippets = [
	'mentions' => <<<'PHP'
use MarkupCarve\Carve\Carve;

// Core syntax: the social option turns mentions and tags into links.
$html = Carve::render($source, new Options(social: new Social(
    mentionUrl: '/users/{name}',
    tagUrl: '/tags/{name}',
)));
PHP,
	'admonition' => $coreRender,
	'inline_footnotes' => $coreRender,
	'ascii_heading_ids' => <<<'PHP'
use MarkupCarve\Carve\Carve;
use MarkupCarve\Carve\Options;
use MarkupCarve\Carve\Option\HeadingIds;

// Core render option: no extension needed.
$html = Carve::render($source, new Options(headingIds: HeadingIds::Ascii));
PHP,
	'lowercase_heading_ids' => <<<'PHP'
use MarkupCarve\Carve\Carve;
use MarkupCarve\Carve\Options;
use MarkupCarve\Carve\Option\HeadingIds;

// Core render option: no extension needed.
$html = Carve::render($source, new Options(headingIds: HeadingIds::Lower));
PHP,
	'frontmatter' => <<<'PHP'
use MarkupCarve\Carve\Carve;
use MarkupCarve\Carve\Ast\Node\Frontmatter;

// Core syntax: frontmatter is the first child of the tree and never rendered.
$document = Carve::parse($source);
$first = $document->children[0] ?? null;
if ($first instanceof Frontmatter) {
    $format = $first->format;  // 'yaml', 'toml', ...
    $content = $first->value; // raw string content
}

$html = Carve::render($document);

// Host code, not Carve: frontmatter renders nothing (C2-H-070), so a host that
// wants it in the page writes the comment itself.
if ($first instanceof Frontmatter) {
    $html = '<!-- frontmatter (' . $first->format . ")\n"
        . str_replace('--', '- -', rtrim($first->value, "\n")) . "\n-->\n" . $html;
}
PHP,
	'toc' => <<<'PHP'
use MarkupCarve\Carve\Carve;
use MarkupCarve\Carve\Extension\Navigation;
use MarkupCarve\Carve\Options;

// Writes a <nav class="toc"> at the top (default) or the bottom of the HTML.
$html = Carve::render($source, new Options(extensions: [
    Navigation::tableOfContents(),
]));

// For a sidebar, split the leading <nav class="toc">...</nav> off the HTML.
PHP,
];
$usageSnippet = function (string $key, string $name) use ($factoryCalls, $transformBundles, $coreSnippets): string {
	if (isset($coreSnippets[$key])) {
		return $coreSnippets[$key];
	}
	$call = $factoryCalls[$key] ?? $name;
	$class = strstr($call, '::', true) ?: $call;
	$uses = 'use MarkupCarve\Carve\Carve;' . "\n" . 'use MarkupCarve\Carve\Options;' . "\n" . 'use MarkupCarve\Carve\Extension\\' . $class . ';' . "\n";
	if ($key === 'default_attributes') {
		$uses .= 'use MarkupCarve\Carve\Ast\NodeType;' . "\n" . 'use MarkupCarve\Carve\Ast\Value\Attributes;' . "\n" . 'use MarkupCarve\Carve\Extension\DefaultAttributes;' . "\n";
	}
	if ($key === 'chart' || $key === 'vega_lite') {
		$uses .= 'use MarkupCarve\Carve\Extension\FenceContent;' . "\n";
	}
	$uses .= "\n";
	if ($key === 'tabs') {
		return $uses . '$html = Carve::render($source, new Options(extensions: [Tabs::bundle()]));';
	}
	if (in_array($key, $transformBundles, true)) {
		return $uses . '$bundle = ' . $call . ";\n"
			. '$html = Carve::renderWithDocumentTransforms($source, $bundle->transforms(),' . "\n"
			. '    new Options(extensions: [$bundle]))->html;';
	}

	return $uses . '$html = Carve::render($source, new Options(extensions: [' . $call . ']));';
};

$this->append('script');
echo $this->Html->css('https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/styles/github.min.css');
echo $this->Html->css('Sandbox.highlighting/hljs-carve.css', ['timestamp' => 'force']);
echo $this->Html->css('Sandbox.highlighting/carve-code.css', ['timestamp' => 'force']);
echo $this->Html->css('https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css');
echo $this->Html->script('https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/highlight.min.js');
echo $this->Html->script('Sandbox.hljs-carve.js');
echo $this->Html->script('Sandbox.hljs-carve-delimited.js');
?>
<script type="module">
import mermaid from 'https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.esm.min.mjs';
import renderMathInElement from 'https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.mjs';
import Chart from 'https://cdn.jsdelivr.net/npm/chart.js@4.4.6/auto/+esm';
mermaid.initialize({ startOnLoad: false, theme: 'default' });
// Render ```chart blocks (FencedRenderExtension text mode): <pre class="chart">
// holds the Chart.js JSON config as escaped text; parse it and draw a canvas.
window.chartRender = function(container) {
	for (const el of container.querySelectorAll('pre.chart')) {
		if (el.dataset.processed) continue;
		el.dataset.processed = 'true';
		let config;
		try {
			config = JSON.parse(el.textContent);
		} catch (e) {
			const err = document.createElement('div');
			err.className = 'alert alert-danger';
			err.textContent = 'Chart JSON error: ' + e.message;
			el.replaceWith(err);
			continue;
		}
		const wrap = document.createElement('div');
		wrap.style.maxWidth = '480px';
		const canvas = document.createElement('canvas');
		wrap.appendChild(canvas);
		el.replaceWith(wrap);
		try {
			new Chart(canvas, config);
		} catch (e) {
			const err = document.createElement('div');
			err.className = 'alert alert-danger';
			err.textContent = 'Chart error: ' + e.message;
			wrap.replaceWith(err);
		}
	}
};
// SpoilerExtension: click (or Enter/Space) to reveal blurred inline/div spoilers.
// details.spoiler is a native <details> and toggles itself, no JS needed.
window.spoilerWire = function(container) {
	for (const el of container.querySelectorAll('span.spoiler, div.spoiler')) {
		if (el.dataset.spoilerWired) continue;
		el.dataset.spoilerWired = 'true';
		el.tabIndex = 0;
		el.setAttribute('role', 'button');
		el.setAttribute('aria-label', 'Spoiler, activate to reveal');
		const sync = () => {
			const revealed = el.classList.contains('revealed');
			el.title = revealed ? 'Click to hide' : 'Click to reveal';
			el.setAttribute('aria-expanded', revealed ? 'true' : 'false');
		};
		sync();
		const toggle = () => { el.classList.toggle('revealed'); sync(); };
		el.addEventListener('click', toggle);
		el.addEventListener('keydown', (e) => {
			if (e.key === 'Enter' || e.key === ' ') {
				e.preventDefault();
				toggle();
			}
		});
	}
};
// Render inline ($...$) and block (\[...\], ```math) math via KaTeX.
window.mathRender = function(container) {
	try {
		renderMathInElement(container, {
			delimiters: [
				{ left: '$$', right: '$$', display: true },
				{ left: '\\[', right: '\\]', display: true },
				{ left: '$', right: '$', display: false },
				{ left: '\\(', right: '\\)', display: false },
			],
			throwOnError: false,
		});
	} catch (e) {
		// Leave the raw \[...\] text in place if KaTeX fails.
	}
};
window.mermaidRender = async function(container) {
	const diagrams = container.querySelectorAll('.mermaid');
	for (const el of diagrams) {
		if (el.dataset.processed) continue;
		el.dataset.processed = 'true';
		const id = 'mermaid-' + Math.random().toString(36).substr(2, 9);
		try {
			const { svg } = await mermaid.render(id, el.textContent);
			el.innerHTML = svg;
		} catch (e) {
			const errBox = document.createElement('div');
			errBox.className = 'alert alert-danger';
			errBox.textContent = 'Mermaid error: ' + e.message;
			el.replaceChildren(errBox);
		}
	}
};
// PlantUML (FencedRenderExtension::plantuml()): <pre class="plantuml"> holds the
// diagram source. Mermaid has no equivalent for Salt GUI mockups or full
// deployment/component UML, so this renders via the Kroki service - deflate the
// source, base64url it, and load the SVG. pako is imported lazily so the page
// only pays for it when a PlantUML block is on screen.
let pakoPromise = null;
function loadPako() {
	if (!pakoPromise) {
		pakoPromise = import('https://cdn.jsdelivr.net/npm/pako@2.1.0/+esm');
	}
	return pakoPromise;
}
function krokiEncode(pako, source) {
	const bytes = pako.deflate(new TextEncoder().encode(source), { level: 9 });
	let bin = '';
	for (const b of bytes) bin += String.fromCharCode(b);
	return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_');
}
window.plantumlRender = async function(container) {
	const blocks = container.querySelectorAll('pre.plantuml');
	if (!blocks.length) return;
	let pako;
	try {
		pako = await loadPako();
	} catch (e) {
		return;
	}
	for (const el of blocks) {
		if (el.dataset.processed) continue;
		el.dataset.processed = 'true';
		try {
			const encoded = krokiEncode(pako, el.textContent.trim());
			const img = document.createElement('img');
			img.src = 'https://kroki.io/plantuml/svg/' + encoded;
			img.alt = 'PlantUML diagram';
			img.loading = 'lazy';
			img.style.maxWidth = '100%';
			img.onerror = () => {
				const err = document.createElement('div');
				err.className = 'alert alert-danger';
				err.textContent = 'PlantUML render failed (Kroki unreachable).';
				img.replaceWith(err);
			};
			el.replaceWith(img);
		} catch (e) {
			const err = document.createElement('div');
			err.className = 'alert alert-danger';
			err.textContent = 'PlantUML error: ' + e.message;
			el.replaceWith(err);
		}
	}
};
// WaveDrom (FencedRenderExtension::wavedrom()): <pre class="wavedrom"> holds the
// timing-diagram JSON. Digital waveforms are outside Mermaid's scope entirely.
let wavedromPromise = null;
window.wavedromRender = async function(container) {
	const blocks = container.querySelectorAll('pre.wavedrom');
	if (!blocks.length) return;
	if (!wavedromPromise) {
		wavedromPromise = import('https://cdn.jsdelivr.net/npm/wavedrom@3.5.0/+esm').catch(() => null);
	}
	const wavedrom = (await wavedromPromise)?.default;
	if (!wavedrom) return;
	blocks.forEach((el, i) => {
		if (el.dataset.processed) return;
		el.dataset.processed = 'true';
		let spec;
		try {
			// WaveDrom specs are JS object literals (unquoted keys); eval in a
			// sandboxed Function is the library's own accepted input form.
			spec = Function('return (' + el.textContent + ')')();
		} catch (e) {
			const err = document.createElement('div');
			err.className = 'alert alert-danger';
			err.textContent = 'WaveDrom JSON error: ' + e.message;
			el.replaceWith(err);
			return;
		}
		try {
			// renderAny returns an onml tree; stringify it to a standalone SVG
			// and inject it (no id-based DOM lookup, so it works out of a live
			// document tree).
			const svg = wavedrom.onml.stringify(wavedrom.renderAny(i, spec, wavedrom.waveSkin));
			const wrap = document.createElement('div');
			wrap.innerHTML = svg;
			el.replaceWith(wrap);
		} catch (e) {
			const err = document.createElement('div');
			err.className = 'alert alert-danger';
			err.textContent = 'WaveDrom error: ' + e.message;
			el.replaceWith(err);
		}
	});
};
// Vega-Lite (FencedRenderExtension text mode): <pre class="vega-lite"> holds the
// spec JSON. Real statistical charts (aggregation, faceting) beyond Mermaid.
let vegaPromise = null;
window.vegaLiteRender = async function(container) {
	const blocks = container.querySelectorAll('pre.vega-lite');
	if (!blocks.length) return;
	if (!vegaPromise) {
		vegaPromise = import('https://cdn.jsdelivr.net/npm/vega-embed@6/+esm').catch(() => null);
	}
	const mod = await vegaPromise;
	const embed = mod?.default;
	if (!embed) return;
	for (const el of blocks) {
		if (el.dataset.processed) continue;
		el.dataset.processed = 'true';
		let spec;
		try {
			spec = JSON.parse(el.textContent);
		} catch (e) {
			const err = document.createElement('div');
			err.className = 'alert alert-danger';
			err.textContent = 'Vega-Lite JSON error: ' + e.message;
			el.replaceWith(err);
			continue;
		}
		const wrap = document.createElement('div');
		el.replaceWith(wrap);
		try {
			await embed(wrap, spec, { actions: false });
		} catch (e) {
			const err = document.createElement('div');
			err.className = 'alert alert-danger';
			err.textContent = 'Vega-Lite error: ' + e.message;
			wrap.replaceWith(err);
		}
	}
};
</script>
<?php
$this->end();
?>
<?= $this->element('carve/output_styles') ?>

<div class="row">
<nav class="actions col-md-2 col-sm-3 col-12">
	<?= $this->element('navigation/carve') ?>
</nav>
<div class="col-md-10 col-sm-9 col-12">

<h2>Carve Extensions</h2>
<p>
	The Carve-PHP library includes a powerful extension system that allows you to customize document processing.
	These built-in extensions demonstrate the capabilities.
</p>

<div class="alert alert-info">
	<strong>How Extensions Work:</strong>
	In Carve 0.2 each standard extension is a factory returning a bundle or definition that claims
	core syntax (a <code>:name[...]</code> span, a <code>::name[...]</code> leaf line, a <code>::: name</code> div, a fence word) and renders it.
	Pass it in the <code>extensions</code> option of <code>Carve::render()</code>; bundles with document
	transforms go through <code>Carve::renderWithDocumentTransforms()</code>. Entries marked
	<em>core</em> need no extension at all.
</div>
<p class="text-muted small">
	The 0.1 plus-bullet extension has no 0.2 counterpart: a bullet marker is <code>-</code> or <code>*</code> (C2-B-034),
	and a line starting with <code>+</code> is text (C2-B-059). The opt-in lint rule <code>djot-plus-bullet</code> finds such lines
	and <code>carve fix</code> rewrites them to <code>-</code>, see the <?= $this->Html->link('Migration Fix', ['action' => 'migrationFix']) ?> page.
</p>

<div class="card mb-4">
	<div class="card-header">
		<h5 class="mb-0">Table of Contents</h5>
	</div>
	<div class="card-body">
		<div class="toc-columns">
			<?php foreach ($groupedExamples as $category => $items) { ?>
			<div class="toc-group">
				<div class="fw-semibold mb-1"><?= h($category) ?></div>
				<ul class="list-unstyled mb-0">
					<?php foreach ($items as $key => $example) { ?>
					<li><a href="#ext-<?= h($key) ?>"><code><?= h($example['name']) ?></code></a></li>
					<?php } ?>
				</ul>
			</div>
			<?php } ?>
			<div class="toc-group">
				<div class="fw-semibold mb-1">Demos</div>
				<ul class="list-unstyled mb-0">
					<li><a href="#ext-toc-position">TOC Auto-Insert Position Demo</a></li>
					<li><a href="#ext-combined">Combined Extensions Demo</a></li>
				</ul>
			</div>
		</div>
	</div>
</div>

<?php foreach ($groupedExamples as $category => $items) { ?>
<h3 class="mt-5 mb-3 pb-1 border-bottom"><?= h($category) ?></h3>
<?php foreach ($items as $key => $example) { ?>
<div class="card mb-4" id="ext-<?= h($key) ?>">
	<div class="card-header">
		<h4 class="mb-0">
			<code><?= h($example['name']) ?></code>
			<a class="header-anchor" href="#ext-<?= h($key) ?>" title="Link to this extension" aria-label="Link to this extension">#</a>
		</h4>
	</div>
	<div class="card-body">
		<p class="lead"><?= preg_replace('/`([^`]+)`/', '<code>$1</code>', h($example['description'])) ?></p>

		<div class="row mb-3">
			<div class="col-md-4">
				<h6>Options:</h6>
				<?php $options = $example['options'] ?? []; ?>
				<?php if ($options) { ?>
					<table class="table table-sm table-bordered">
						<tbody>
						<?php foreach ($options as $option => $value) { ?>
							<tr>
								<td><code><?= h($option) ?></code></td>
								<td><code><?= h($value) ?></code></td>
							</tr>
						<?php } ?>
						</tbody>
					</table>
				<?php } else { ?>
					<p class="text-muted small mb-0">None.</p>
				<?php } ?>
			</div>
			<div class="col-md-8">
				<h6>Usage Example:</h6>
				<pre class="bg-light p-2 border rounded"><code class="language-php"><?= h($usageSnippet($key, $example['name'])) ?></code></pre>
			</div>
		</div>

		<h6>Live Demo:</h6>
		<div class="row">
			<div class="col-md-6">
				<div class="mb-2">
					<label class="form-label">Carve Input:</label>
					<textarea class="form-control font-monospace carve-input" rows="8" data-extension="<?= h($key) ?>"><?= h($example['example_carve']) ?></textarea>
				</div>
				<button class="btn btn-primary btn-sm convert-btn" data-extension="<?= h($key) ?>">
					<i class="bi bi-arrow-right-circle"></i> Convert
				</button>
			</div>
			<div class="col-md-6">
				<label class="form-label">HTML Output:</label>
				<div class="border rounded p-3 bg-white html-output carve carve-rendered" data-extension="<?= h($key) ?>" style="min-height: 150px;">
					<span class="text-muted">Click "Convert" to see the output...</span>
				</div>
				<?php if ($key === 'toc') { ?>
				<label class="form-label mt-2">Table of Contents (split off the HTML):</label>
				<div class="border rounded p-3 bg-light toc-output carve" data-extension="<?= h($key) ?>" style="min-height: 100px;">
					<span class="text-muted">TOC will appear here...</span>
				</div>
				<?php } ?>
				<?php if ($key === 'smart_quotes') { ?>
				<div class="mt-2 mb-2">
					<label class="form-label" for="smart-quotes-locale"><code>locale</code>:</label>
					<select class="form-select form-select-sm smart-quotes-locale" id="smart-quotes-locale" data-extension="<?= h($key) ?>" style="width: auto; display: inline-block;">
						<option value="en">en - English "..."  '...'</option>
						<option value="de" selected>de - German „..."  ‚...'</option>
						<option value="de-CH">de-CH - Swiss «...»  ‹...›</option>
						<option value="fr">fr - French « ... »  ‹ ... ›</option>
						<option value="it">it - Italian «...»  "..."</option>
						<option value="es">es - Spanish «...»  "..."</option>
						<option value="pt">pt - Portuguese «...»  "..."</option>
						<option value="nl">nl - Dutch "..."  '...'</option>
						<option value="pl">pl - Polish „..."  ‚...'</option>
						<option value="cs">cs - Czech „..."  ‚...'</option>
						<option value="hu">hu - Hungarian „..."  ‚...'</option>
						<option value="da">da - Danish „..."  ‚...'</option>
						<option value="sv">sv - Swedish "..."  '...'</option>
						<option value="fi">fi - Finnish "..."  '...'</option>
						<option value="nb">nb - Norwegian «...»  '...'</option>
						<option value="ru">ru - Russian «...»  „..."</option>
						<option value="uk">uk - Ukrainian «...»  „..."</option>
						<option value="ja">ja - Japanese 「...」  『...』</option>
						<option value="zh">zh - Chinese 「...」  『...』</option>
					</select>
				</div>
				<?php } ?>
				<?php if ($key === 'frontmatter') { ?>
				<?php if ($this->Configure->read('debug')) { ?>
				<div class="form-check mt-2 mb-2">
					<input class="form-check-input frontmatter-comment-toggle" type="checkbox" id="frontmatter-render-comment" data-extension="<?= h($key) ?>">
					<label class="form-check-label" for="frontmatter-render-comment">Write the frontmatter as an HTML comment (host code, see the raw HTML)</label>
				</div>
				<?php } ?>
				<label class="form-label mt-2">Frontmatter read from the tree:</label>
				<div class="border rounded p-3 bg-light frontmatter-output" data-extension="<?= h($key) ?>" style="min-height: 100px;">
					<span class="text-muted">Frontmatter data will appear here...</span>
				</div>
				<?php } ?>
			</div>
		</div>

		<div class="mt-3">
			<h6>View Raw HTML:</h6>
			<pre class="bg-dark text-light p-2 border rounded raw-html-output" data-extension="<?= h($key) ?>" style="max-height: 150px; overflow-y: auto; font-size: 0.8em;"><code>Click "Convert" to see raw HTML...</code></pre>
		</div>
	</div>
</div>
<?php } ?>
<?php } ?>

<div class="card mb-4" id="ext-toc-position">
	<div class="card-header bg-info text-white">
		<h4 class="mb-0">
			<i class="bi bi-list-nested"></i> TOC Auto-Insert Position Demo
		</h4>
	</div>
	<div class="card-body">
		<p class="lead">
			<code>Navigation::tableOfContents()</code> inserts the TOC at the top or bottom of the document
			using the <code>position</code> parameter.
		</p>

		<div class="row mb-3">
			<div class="col-md-6">
				<h6>Usage Example:</h6>
				<pre class="bg-light p-2 border rounded"><code class="language-php">use MarkupCarve\Carve\Carve;
use MarkupCarve\Carve\Options;
use MarkupCarve\Carve\Extension\Navigation;
use MarkupCarve\Carve\Extension\TocPosition;

// Insert the TOC at the top of the document (default)
$html = Carve::render($source, new Options(extensions: [
    Navigation::tableOfContents(position: TocPosition::Top),
]));

// Or at the bottom
$html = Carve::render($source, new Options(extensions: [
    Navigation::tableOfContents(position: TocPosition::Bottom),
]));</code></pre>
			</div>
			<div class="col-md-6">
				<h6>Position Options:</h6>
				<div class="btn-group w-100 mb-3" role="group">
					<input type="radio" class="btn-check" name="toc-position" id="toc-pos-top" value="top" checked>
					<label class="btn btn-outline-info" for="toc-pos-top">Top</label>
					<input type="radio" class="btn-check" name="toc-position" id="toc-pos-bottom" value="bottom">
					<label class="btn btn-outline-info" for="toc-pos-bottom">Bottom</label>
				</div>
			</div>
		</div>

		<div class="row">
			<div class="col-md-5">
				<div class="mb-2">
					<label class="form-label">Carve Input:</label>
					<textarea class="form-control font-monospace" id="toc-position-input" rows="10">= Welcome

Introduction paragraph.

== Getting Started

First steps to begin.

=== Installation

How to install.

== Configuration

Setup options.

== Conclusion

Final thoughts.</textarea>
				</div>
				<button class="btn btn-info" id="toc-position-convert-btn">
					<i class="bi bi-arrow-right-circle"></i> Convert with Position
				</button>
			</div>
			<div class="col-md-7">
				<label class="form-label">HTML Output (with TOC auto-inserted):</label>
				<div class="border rounded p-3 bg-white carve" id="toc-position-output" style="min-height: 200px; max-height: 400px; overflow-y: auto;">
					<span class="text-muted">Click "Convert" to see the output with TOC inserted...</span>
				</div>
			</div>
		</div>
	</div>
</div>

<div class="card mb-4" id="ext-combined">
	<div class="card-header bg-success text-white">
		<h4 class="mb-0">
			<i class="bi bi-layers"></i> Combined Extensions Demo
		</h4>
	</div>
	<div class="card-body">
		<p class="lead">Extensions can be combined! Enable multiple extensions to see how they work together.</p>

		<div class="row mb-3">
			<div class="col-12">
				<h6>Enable Extensions:</h6>
				<div class="d-flex flex-wrap gap-3">
					<?php foreach ($examples as $key => $example) { ?>
					<div class="form-check">
						<input class="form-check-input combined-ext-toggle" type="checkbox" value="<?= h($key) ?>" id="toggle-<?= h($key) ?>" checked>
						<label class="form-check-label" for="toggle-<?= h($key) ?>">
							<?= h($example['name']) ?>
						</label>
					</div>
					<?php } ?>
				</div>
			</div>
		</div>

		<div class="row">
			<div class="col-md-6">
				<div class="mb-2">
					<label class="form-label">Carve Input:</label>
					<textarea class="form-control font-monospace" id="combined-input" rows="12">= Welcome to Carve Extensions

Check out https://github.com/markup-carve/carve for the official documentation.

== Features

Thanks to @johndoe for implementing this!

Visit [GitHub](https://github.com/markup-carve/carve-php) for the source code.

=== Contact

Reach out at support@example.com for help.

Or contact @alice and @bob directly.</textarea>
				</div>
				<button class="btn btn-success" id="combined-convert-btn">
					<i class="bi bi-play-fill"></i> Convert with Selected Extensions
				</button>
			</div>
			<div class="col-md-6">
				<label class="form-label">HTML Output:</label>
				<div class="border rounded p-3 bg-white carve carve-rendered" id="combined-html-output" style="min-height: 200px;">
					<span class="text-muted">Click "Convert" to see the output...</span>
				</div>
				<label class="form-label mt-2">Table of Contents:</label>
				<div class="border rounded p-3 bg-light carve" id="combined-toc-output" style="min-height: 80px;">
					<span class="text-muted">TOC will appear here (if enabled)...</span>
				</div>
			</div>
		</div>

		<div class="mt-3">
			<h6>View Raw HTML:</h6>
			<pre class="bg-dark text-light p-2 border rounded" id="combined-raw-output" style="max-height: 200px; overflow-y: auto; font-size: 0.8em;"><code>Click "Convert" to see raw HTML...</code></pre>
		</div>
	</div>
</div>

</div>
</div>

<style>
/* Per-extension header anchor: faded until the card header is hovered */
.card-header h4 .header-anchor {
	margin-left: 0.4rem;
	color: #adb5bd;
	font-weight: 400;
	text-decoration: none;
	opacity: 0;
	transition: opacity 0.12s;
}
.card-header:hover .header-anchor,
.header-anchor:focus {
	opacity: 1;
}
.header-anchor:hover {
	color: #0d6efd;
}
/* Table of Contents: balanced multi-column, groups kept intact */
.toc-columns {
	column-count: 3;
	column-gap: 1.5rem;
}
.toc-group {
	break-inside: avoid;
	margin-bottom: 0.85rem;
}
@media (max-width: 992px) {
	.toc-columns { column-count: 2; }
}
@media (max-width: 576px) {
	.toc-columns { column-count: 1; }
}

#toc-position-output nav.toc {
	background-color: #f8f9fa;
	border: 1px solid #dee2e6;
	border-radius: 0.375rem;
	padding: 1rem;
	margin-bottom: 1rem;
	font-size: 0.9em;
}
#toc-position-output nav.toc::before {
	content: "Table of Contents";
	display: block;
	font-weight: bold;
	margin-bottom: 0.5rem;
	color: #495057;
}
#toc-position-output nav.toc ul {
	list-style: none;
	padding-left: 1em;
	margin: 0;
}
#toc-position-output nav.toc > ul {
	padding-left: 0;
}
#toc-position-output nav.toc li {
	margin: 0.25em 0;
}
#toc-position-output nav.toc a {
	text-decoration: none;
	color: #0d6efd;
}
#toc-position-output nav.toc a:hover {
	text-decoration: underline;
}
</style>

<?php $this->Html->scriptStart(['block' => true]); ?>
(function() {
	const convertUrl = <?= json_encode($this->Url->build(['action' => 'convertWithExtensions'])) ?>;

	// Individual extension demos
	document.querySelectorAll('.convert-btn').forEach(btn => {
		btn.addEventListener('click', async function() {
			const ext = this.dataset.extension;
			const input = document.querySelector(`.carve-input[data-extension="${ext}"]`);
			const htmlOutput = document.querySelector(`.html-output[data-extension="${ext}"]`);
			const rawOutput = document.querySelector(`.raw-html-output[data-extension="${ext}"]`);
			const tocOutput = document.querySelector(`.toc-output[data-extension="${ext}"]`);
			const frontmatterOutput = document.querySelector(`.frontmatter-output[data-extension="${ext}"]`);
			const smartQuotesLocale = document.querySelector(`.smart-quotes-locale[data-extension="${ext}"]`);
			const frontmatterCommentToggle = document.querySelector(`.frontmatter-comment-toggle[data-extension="${ext}"]`);

			this.disabled = true;
			this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Converting...';

			try {
				const params = new URLSearchParams({
					carve: input.value,
					'extensions[]': ext,
				});
				if (smartQuotesLocale) {
					params.append('smart_quotes_locale', smartQuotesLocale.value);
				}
				if (frontmatterCommentToggle && frontmatterCommentToggle.checked) {
					params.append('frontmatter_as_comment', '1');
				}

				const response = await fetch(convertUrl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
						'X-Requested-With': 'XMLHttpRequest',
					},
					body: params,
				});

				const result = await response.json();

				if (result.error) {
					htmlOutput.innerHTML = '<div class="alert alert-danger">' + escapeHtml(result.error) + '</div>';
					rawOutput.querySelector('code').textContent = 'Error: ' + result.error;
				} else {
					htmlOutput.innerHTML = result.html || '<span class="text-muted">No output</span>';
					rawOutput.querySelector('code').textContent = result.rawHtml || result.html || 'No output';

					if (tocOutput) {
						tocOutput.innerHTML = result.toc || '<span class="text-muted">No headings found</span>';
					}

					// Display frontmatter data if present
					if (frontmatterOutput && result.frontmatter) {
						frontmatterOutput.innerHTML =
							'<div class="mb-2"><strong>Format:</strong> <code>' + escapeHtml(result.frontmatter.format) + '</code></div>' +
							'<div><strong>Content:</strong></div>' +
							'<pre class="bg-dark text-light p-2 rounded mt-1 mb-0" style="font-size: 0.85em;"><code>' + escapeHtml(result.frontmatter.content) + '</code></pre>';
					} else if (frontmatterOutput) {
						frontmatterOutput.innerHTML = '<span class="text-muted">No frontmatter found in document</span>';
					}

					// Render Mermaid diagrams if present
					if (window.mermaidRender) {
						await window.mermaidRender(htmlOutput);
					}
					if (window.plantumlRender) {
						await window.plantumlRender(htmlOutput);
					}
					if (window.wavedromRender) {
						await window.wavedromRender(htmlOutput);
					}
					if (window.vegaLiteRender) {
						await window.vegaLiteRender(htmlOutput);
					}
					if (window.mathRender) {
						window.mathRender(htmlOutput);
					}
					if (window.chartRender) {
						window.chartRender(htmlOutput);
					}
					if (window.spoilerWire) {
						window.spoilerWire(htmlOutput);
					}
				}
			} catch (e) {
				htmlOutput.innerHTML = '<div class="alert alert-danger">Request failed: ' + escapeHtml(e.message) + '</div>';
			}

			this.disabled = false;
			this.innerHTML = '<i class="bi bi-arrow-right-circle"></i> Convert';
		});
	});

	// TOC position demo
	document.getElementById('toc-position-convert-btn').addEventListener('click', async function() {
		const input = document.getElementById('toc-position-input');
		const output = document.getElementById('toc-position-output');
		const position = document.querySelector('input[name="toc-position"]:checked').value;

		this.disabled = true;
		this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Converting...';

		try {
			const response = await fetch(convertUrl, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded',
					'X-Requested-With': 'XMLHttpRequest',
				},
				body: new URLSearchParams({
					carve: input.value,
					'extensions[]': position === 'top' ? 'toc_top' : 'toc_bottom',
				}),
			});

			const result = await response.json();

			if (result.error) {
				output.innerHTML = '<div class="alert alert-danger">' + escapeHtml(result.error) + '</div>';
			} else {
				output.innerHTML = result.html || '<span class="text-muted">No output</span>';
			}
		} catch (e) {
			output.innerHTML = '<div class="alert alert-danger">Request failed: ' + escapeHtml(e.message) + '</div>';
		}

		this.disabled = false;
		this.innerHTML = '<i class="bi bi-arrow-right-circle"></i> Convert with Position';
	});

	// Combined demo
	document.getElementById('combined-convert-btn').addEventListener('click', async function() {
		const input = document.getElementById('combined-input');
		const htmlOutput = document.getElementById('combined-html-output');
		const rawOutput = document.getElementById('combined-raw-output');
		const tocOutput = document.getElementById('combined-toc-output');

		const enabledExtensions = Array.from(document.querySelectorAll('.combined-ext-toggle:checked'))
			.map(cb => cb.value);

		this.disabled = true;
		this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Converting...';

		try {
			const params = new URLSearchParams();
			params.append('carve', input.value);
			enabledExtensions.forEach(ext => params.append('extensions[]', ext));

			const response = await fetch(convertUrl, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded',
					'X-Requested-With': 'XMLHttpRequest',
				},
				body: params,
			});

			const result = await response.json();

			if (result.error) {
				htmlOutput.innerHTML = '<div class="alert alert-danger">' + escapeHtml(result.error) + '</div>';
				rawOutput.querySelector('code').textContent = 'Error: ' + result.error;
			} else {
				htmlOutput.innerHTML = result.html || '<span class="text-muted">No output</span>';
				rawOutput.querySelector('code').textContent = result.rawHtml || result.html || 'No output';
				tocOutput.innerHTML = result.toc || '<span class="text-muted">TOC extension not enabled or no headings found</span>';

				// Render Mermaid diagrams if present
				if (window.mermaidRender) {
					await window.mermaidRender(htmlOutput);
				}
				if (window.mathRender) {
					window.mathRender(htmlOutput);
				}
				if (window.chartRender) {
					window.chartRender(htmlOutput);
				}
				if (window.spoilerWire) {
					window.spoilerWire(htmlOutput);
				}
			}
		} catch (e) {
			htmlOutput.innerHTML = '<div class="alert alert-danger">Request failed: ' + escapeHtml(e.message) + '</div>';
		}

		this.disabled = false;
		this.innerHTML = '<i class="bi bi-play-fill"></i> Convert with Selected Extensions';
	});

	function escapeHtml(text) {
		const div = document.createElement('div');
		div.textContent = text;
		return div.innerHTML;
	}

	// Highlight PHP code blocks
	document.querySelectorAll('pre code.language-php').forEach(el => {
		hljs.highlightElement(el);
	});
})();
<?php $this->Html->scriptEnd(); ?>
