<?php
/**
 * @var \App\View\AppView $this
 * @var bool $debugMode
 * @var string|null $carveVersion
 * @var array<string, string> $enabledExtensions
 * @var array<string, array{title: string, source: string}> $carveSnippets
 */

$this->append('css');
echo $this->Html->css('https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/styles/github.min.css');
echo $this->Html->css('Sandbox.highlighting/hljs-carve.css', ['timestamp' => 'force']);
echo $this->Html->css('Sandbox.highlighting/carve-code.css', ['timestamp' => 'force']);
// Table marker colors for highlight.js: boundaries, headers, alignment, spans and continuations.
echo $this->Html->css('Sandbox.carve/table-tokens.css', ['timestamp' => 'force']);
$this->end();
$this->append('script');
echo $this->Html->css('https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css');
echo $this->Html->script('https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/highlight.min.js');
echo $this->Html->script('Sandbox.hljs-carve.js', ['timestamp' => 'force']);
echo $this->Html->script('Sandbox.hljs-carve-delimited.js', ['timestamp' => 'force']);
// The editor reads list structure through the engine; it degrades to plain editing until it has loaded.
echo $this->Html->script('carve-js.min.js', ['defer' => true, 'timestamp' => 'force']);
// Built by `composer assets`, so the URL carries the file time to outlive browser caches across deploys.
echo $this->Html->script('Sandbox.carve-editor.min.js', ['timestamp' => 'force']);
?>
<script type="module">
import renderMathInElement from 'https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.mjs';
import Chart from 'https://cdn.jsdelivr.net/npm/chart.js@4.4.6/auto/+esm';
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
// Present {.diff} language fences without losing highlight.js token markup.
window.carveRenderLanguageDiff = function(code) {
	const escape = function(text) {
		const div = document.createElement('div');
		div.textContent = text;

		return div.innerHTML;
	};
	const pre = code.parentElement;
	if (!pre || !pre.classList.contains('diff')) {
		return false;
	}
	const languageClass = Array.from(code.classList).find(name => name.startsWith('language-'));
	const language = languageClass ? languageClass.slice('language-'.length) : '';
	const lines = code.textContent.replace(/\n$/, '').split('\n');
	code.innerHTML = lines.map(line => {
		const marker = line[0] === '+' || line[0] === '-' || line[0] === ' ' ? line[0] : ' ';
		const body = marker === line[0] ? line.slice(1) : line;
		const highlighted = language && hljs.getLanguage(language)
			? hljs.highlight(body, { language }).value
			: escape(body);
		const kind = marker === '+' ? ' diff add' : marker === '-' ? ' diff remove' : '';
		return '<span class="line' + kind + '"><span class="diff-marker" aria-hidden="true">'
			+ escape(marker) + '</span><span class="diff-content">' + highlighted + '</span></span>';
	}).join('\n');
	pre.classList.add('has-diff');
	code.setAttribute('data-highlighted', 'yes');
	return true;
};
</script>
<?php
$this->end();

$defaultCarve = <<<'CARVE'
= Carve Playground

This is a *Carve* markup demo.
Try editing this text!

***

{#features}
== Features

- /emphasis/, *strong*, and {_underline_} text
- {=highlighted=} and {~struck~} text
- {+inserted+} and {-deleted-} text
- Links: [Carve docs](https://github.com/markup-carve/carve)
- Inline `code` spans

=== Code Block

```php
<?php
echo "Hello, World!";
```

=== Language Diff

{.diff}
```js
  let fileIcon = document.querySelector("li.file-entry > span.icon");
- fileIcon.classList.add("icon-file-text");
+ fileIcon.classList.remove("icon-file-text");
```

=== Blockquote

> The best way to predict the future is to invent it.
^ Alan Kay

=== Table

{.table .table-striped}
|= Name |= Type |
| Carve | Markup |
| PHP | Code |

=== Lists

. A *cool*
. automatically *numbered*
  - sub
    - subsub
. nested *list*

=== Task List

- [ ] Write documentation
- [x] Create examples
- [x] Test features

=== Definition List

:: Carve
: A lightweight markup language with clean syntax.
:: Markdown
:: Djot
: The predecessors that inspired Carve.

=== Super/Subscript

- Superscript: 2{^10^} = 1024
- Subscript: H{,2,}O

=== Footnotes & Cross-references

Reference footnote[^1] and an inline footnote^[a quick aside, written inline].

Jump back to the </#features> section.

=== Extensions (on by default)

Bare links autolink: https://github.com/markup-carve/carve. Press [Esc]{kbd} to
close, and [HTML]{abbr="HyperText Markup Language"} gets a tooltip. See the
:wiki[Getting Started] wiki page.

::: tip
Admonitions render as styled callouts. Tick "Disable extensions" above to turn
all of this back into plain text.
:::

[^1]: This is the footnote content.
CARVE;
?>

<nav class="actions col-md-2 col-sm-3 col-12">
	<?= $this->element('navigation/carve') ?>
</nav>
<div class="col-md-10 col-sm-9 col-12">

<h2>Carve Playground</h2>
<p>
	<a href="https://github.com/markup-carve/carve-php" target="_blank">[Carve-PHP<?php if ($carveVersion) { ?> <?= h($carveVersion) ?><?php } ?>]</a> converts
	<a href="https://github.com/markup-carve/carve" target="_blank">Carve</a> markup to HTML.
	Edit the source and see the result <span class="d-none d-md-inline">on the right</span><span class="d-md-none">below</span>.
</p>

<div class="row gy-2 mb-2 align-items-center">
	<div class="col-auto">
		<label class="form-label small mb-0 me-1">Profile:</label>
		<select class="form-select form-select-sm d-inline-block w-auto" id="opt-profile" title="Profile restricts which features are allowed">
			<option value="">No filter</option>
			<option value="full">Full (all features)</option>
			<option value="article">Article (no raw HTML)</option>
			<option value="comment">Comment (no headings/images/tables)</option>
			<option value="minimal">Minimal (no links/highlights)</option>
		</select>
	</div>
	<div class="col-auto">
		<label class="form-label small mb-0 me-1">On violation:</label>
		<select class="form-select form-select-sm d-inline-block w-auto" id="opt-filter-mode" title="Carve 0.2 renders what a profile refuses as text and reports it; Error fails the render instead (the 0.1 Strip mode is gone)">
			<option value="to_text">Render as text</option>
			<option value="error">Error</option>
		</select>
	</div>
	<div class="col-auto ms-auto">
		<span id="render-time" class="badge bg-light text-secondary border me-2" title="Server-side parse + render time" style="display: none;"></span>
		<span id="loading-indicator" class="me-2" style="opacity: 0;">
			<span class="spinner-border spinner-border-sm text-secondary" role="status"></span>
		</span>
		<button type="button" class="btn btn-sm btn-outline-primary me-2" id="btn-share" title="Copy shareable link">
			<i class="bi bi-share"></i> Share
		</button>
		<div class="btn-group btn-group-sm" role="group">
			<input type="radio" class="btn-check" name="view-mode" id="view-rendered" value="rendered" checked>
			<label class="btn btn-outline-secondary" for="view-rendered">Preview</label>
			<input type="radio" class="btn-check" name="view-mode" id="view-source" value="source">
			<label class="btn btn-outline-secondary" for="view-source">HTML</label>
		</div>
	</div>
</div>
<div class="row gy-2 mb-2 align-items-center">
	<div class="col-auto">
		<div class="form-check form-check-inline">
			<input class="form-check-input" type="checkbox" id="opt-warnings">
			<label class="form-check-label" for="opt-warnings">Warnings</label>
		</div>
	</div>
	<div class="col-auto">
		<div class="form-check form-check-inline">
			<input class="form-check-input" type="checkbox" id="opt-strict">
			<label class="form-check-label" for="opt-strict" title="Like carve render --strict (C2-T-051): any parse or render entry fails the render, the HTML is still shown">Strict</label>
		</div>
	</div>
	<div class="col-auto">
		<div class="form-check form-check-inline">
			<input class="form-check-input" type="checkbox" id="opt-disable-ext">
			<label class="form-check-label" for="opt-disable-ext" title="Render plain spec Carve without the default extension set (see bottom of page)">Disable extensions</label>
		</div>
	</div>
	<div class="col-auto">
		<div class="form-check form-check-inline">
			<input class="form-check-input" type="checkbox" id="opt-soft-break-br">
			<label class="form-check-label" for="opt-soft-break-br" title="Markdown compatibility: render soft breaks (single newlines) as visible <br> tags.">Soft break as &lt;br&gt;</label>
		</div>
	</div>
	<?php if ($debugMode) { ?>
	<div class="col-auto">
		<div class="form-check form-check-inline">
			<input class="form-check-input" type="checkbox" id="opt-raw">
			<label class="form-check-label text-danger" for="opt-raw" title="Disable HTML sanitization (debug only)">Raw</label>
		</div>
	</div>
	<?php } ?>
</div>

<div id="alert-container"></div>

<?= $this->element('carve/output_styles') ?>

<div class="row" id="carve-workspace">
	<div class="col-md-6">
		<div class="btn-toolbar mb-1" role="toolbar" id="carve-toolbar" style="row-gap: 0.3rem;">
			<!-- Primary row: the common formatting, always visible. -->
			<div class="btn-group btn-group-sm me-1" role="group">
				<button type="button" class="btn btn-outline-secondary" data-wrap="*" title="Bold"><i class="bi bi-type-bold"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-wrap="/" title="Italic"><i class="bi bi-type-italic"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-wrap="{_" data-wrap-end="_}" title="Underline"><i class="bi bi-type-underline"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-wrap="{=" data-wrap-end="=}" title="Highlight"><i class="bi bi-pencil-fill"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-wrap="{~" data-wrap-end="~}" title="Strikethrough"><i class="bi bi-type-strikethrough"></i></button>
			</div>
			<div class="btn-group btn-group-sm me-1" role="group">
				<div class="btn-group btn-group-sm" role="group">
					<button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Heading level"><i class="bi bi-type-h1"></i></button>
					<ul class="dropdown-menu">
						<li><button type="button" class="dropdown-item" data-prefix="= ">Heading 1</button></li>
						<li><button type="button" class="dropdown-item" data-prefix="== ">Heading 2</button></li>
						<li><button type="button" class="dropdown-item" data-prefix="=== ">Heading 3</button></li>
						<li><button type="button" class="dropdown-item" data-prefix="==== ">Heading 4</button></li>
						<li><button type="button" class="dropdown-item" data-prefix="===== ">Heading 5</button></li>
						<li><button type="button" class="dropdown-item" data-prefix="====== ">Heading 6</button></li>
					</ul>
				</div>
				<button type="button" class="btn btn-outline-secondary" data-prefix="> " title="Quote"><i class="bi bi-quote"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-prefix="- " title="List"><i class="bi bi-list-ul"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-prefix="1. " title="Numbered list"><i class="bi bi-list-ol"></i></button>
			</div>
			<div class="btn-group btn-group-sm me-1" role="group">
				<button type="button" class="btn btn-outline-secondary" data-wrap="`" title="Inline code"><i class="bi bi-code"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-action="link" title="Link"><i class="bi bi-link-45deg"></i></button>
			</div>
			<button type="button" class="btn btn-outline-secondary btn-sm me-1" id="toggle-more" title="More: inserted/deleted, super/subscript, abbreviation, code/line block, task list, image, table, rule, admonition"><i class="bi bi-three-dots"></i></button>
			<!-- Secondary row: folded by default, revealed by the toggle above. -->
			<div class="btn-group btn-group-sm me-1 d-none" role="group" id="toolbar-more">
				<button type="button" class="btn btn-outline-secondary" data-wrap="{+" data-wrap-end="+}" title="Inserted"><i class="bi bi-plus-square"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-wrap="{-" data-wrap-end="-}" title="Deleted"><i class="bi bi-dash-square"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-wrap="{^" data-wrap-end="^}" title="Superscript"><i class="bi bi-superscript"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-wrap="{," data-wrap-end=",}" title="Subscript"><i class="bi bi-subscript"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-wrap="[" data-wrap-end="]{abbr=&quot;...&quot;}" title="Abbreviation [term]{abbr=&quot;...&quot;}"><i class="bi bi-fonts"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-block="```\n\n```\n" data-cursor="-5" title="Code block"><i class="bi bi-file-code"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-block="::: |\n\n:::\n" data-cursor="-5" title="Line block (verse / preserved line breaks)"><i class="bi bi-text-left"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-prefix="- [ ] " title="Task list"><i class="bi bi-check2-square"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-action="image" title="Image"><i class="bi bi-image"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-action="table" title="Table"><i class="bi bi-table"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-block="***\n" title="Horizontal rule"><i class="bi bi-hr"></i></button>
				<button type="button" class="btn btn-outline-secondary" data-block="::: note\n\n:::\n" data-cursor="-5" title="Admonition (note / tip / warning / ...)"><i class="bi bi-info-square"></i></button>
			</div>
			<div class="d-flex ms-auto me-1" id="toolbar-format">
				<!-- Fixed-width slot: showing or clearing the hint never moves the buttons. -->
				<span class="small text-muted text-end text-truncate align-self-center me-2" id="format-hint" aria-live="polite"></span>
				<div class="btn-group btn-group-sm" role="group">
					<button type="button" class="btn btn-outline-secondary" id="btn-format" title="Format: rewrite the source as canonical Carve (Ctrl+Z undoes it)"><i class="bi bi-magic"></i> Format</button>
					<input type="checkbox" class="btn-check" id="opt-align-tables" autocomplete="off">
					<label class="btn btn-outline-secondary" for="opt-align-tables" title="When formatting, pad table cells so the columns line up"><i class="bi bi-table"></i> Align tables</label>
				</div>
			</div>
			<div class="btn-group btn-group-sm" role="group">
				<button type="button" class="btn btn-outline-secondary" id="btn-wrap" aria-pressed="false" title="Wrap long lines (off: scroll horizontally, keeps aligned tables readable)"><i class="bi bi-text-wrap"></i></button>
				<button type="button" class="btn btn-outline-secondary" id="btn-fullscreen" aria-pressed="false" title="Full screen editor and preview (Esc to exit)"><i class="bi bi-arrows-fullscreen"></i></button>
			</div>
		</div>
		<textarea id="carve-input" class="form-control font-monospace" rows="20" wrap="off" placeholder="Enter Carve markup..."><?= h($defaultCarve) ?></textarea>
	</div>
	<div class="col-md-6">
<style>
/* Scroll sync writes offsets directly. Smooth scrolling would turn every write into a
   multi-frame animation whose intermediate offsets echo back as user scrolls. */
#carve-input, #output-rendered, #output-source {
	scroll-behavior: auto;
}
#carve-input[wrap="off"] {
	white-space: pre;
	overflow-x: auto;
}
.carve-cm {
	height: 30rem;
}
#format-hint {
	width: 12rem;
}
#toolbar-more {
	flex-wrap: wrap;
}
#toolbar-more > .btn {
	flex-grow: 0;
}
@media (max-width: 767.98px) {
	/* The hint gets its own line, so it takes no width from the buttons. */
	#toolbar-format {
		display: contents !important;
	}
	#toolbar-format > .btn-group {
		margin-right: 0.25rem;
	}
	#format-hint {
		order: 1;
		width: 100%;
	}
	#carve-workspace > .col-md-6 + .col-md-6 {
		margin-top: 0.75rem;
	}
}
/* Line numbers go into the page margin where the container leaves one. */
@media (min-width: 1400px) {
	#carve-workspace:not(.carve-fullscreen) .carve-cm {
		margin-left: calc(-1 * var(--carve-gutter-w, 0px));
	}
}
#carve-workspace.carve-fullscreen {
	position: fixed;
	inset: 0;
	z-index: 1050;
	margin: 0;
	padding: 0.75rem 0.5rem;
	flex-wrap: nowrap;
	background: var(--bs-body-bg, #fff);
}
#carve-workspace.carve-fullscreen > .col-md-6 {
	flex: 1 1 0;
	width: auto;
	min-width: 0;
	display: flex;
	flex-direction: column;
}
#carve-workspace.carve-fullscreen #carve-input,
#carve-workspace.carve-fullscreen .carve-cm,
#carve-workspace.carve-fullscreen #output-rendered,
#carve-workspace.carve-fullscreen #output-source {
	flex: 1 1 auto;
	min-height: 0 !important;
	max-height: none !important;
	height: auto;
	resize: none;
}
@media (max-width: 767.98px) {
	#carve-workspace.carve-fullscreen {
		flex-direction: column;
	}
	#carve-workspace.carve-fullscreen > .col-md-6 {
		min-height: 0;
	}
}
body.carve-fullscreen-open {
	overflow: hidden;
}
body.carve-fullscreen-open #feedbackit-slideout {
	display: none !important; /* shown through an inline style */
}
/* Cursor-follow highlight + click-to-jump affordance (scroll-sync anchors) */
#output-rendered [data-source-line] {
	cursor: pointer;
}
#output-rendered .pos-active {
	outline: 2px solid rgba(13, 110, 253, 0.35);
	background: rgba(13, 110, 253, 0.08);
	border-radius: 2px;
}
.section-copy-link {
	font-size: 0.75em;
	opacity: 0.45;
	text-decoration: none;
}
.section-copy-link:hover,
.section-copy-link:focus {
	opacity: 1;
}
.section-heading {
	display: flex;
	align-items: baseline;
	gap: 0.25rem;
}
</style>
		<div id="output-rendered" class="carve carve-rendered border rounded p-3 bg-white" style="min-height: 100%; max-height: 480px; overflow-y: auto;"></div>
		<pre id="output-source" class="border rounded p-3 bg-light d-none" style="min-height: 100%; max-height: 480px; overflow-y: auto; margin: 0;"><code></code></pre>
	</div>
</div>

<p class="text-muted small mt-2">
	<i class="bi bi-shield-check"></i>
	Output is XHTMLed and sanitized via <a href="https://github.com/ezyang/htmlpurifier" target="_blank">HTMLPurifier</a> for security.
	For raw output (attributes beyond class/id), clone the <a href="https://github.com/dereuromark/cakephp-sandbox" target="_blank">sandbox repo</a> and run locally in debug mode.
</p>

<div class="modal fade" id="insertModal" tabindex="-1">
	<div class="modal-dialog modal-sm">
		<div class="modal-content">
			<div class="modal-header py-2">
				<h5 class="modal-title" id="insertModalTitle">Insert</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
			</div>
			<div class="modal-body py-2">
				<div class="mb-2">
					<label for="insertUrl" class="form-label small mb-1">URL</label>
					<input type="url" class="form-control form-control-sm" id="insertUrl" placeholder="https://">
				</div>
				<div class="mb-0">
					<label for="insertText" class="form-label small mb-1" id="insertTextLabel">Text</label>
					<input type="text" class="form-control form-control-sm" id="insertText">
					<small class="text-muted" id="insertTextHint"></small>
				</div>
			</div>
			<div class="modal-footer py-2">
				<button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
				<button type="button" class="btn btn-sm btn-primary" id="insertConfirm">Insert</button>
			</div>
		</div>
	</div>
</div>

<div class="section-heading"><h3 class="mt-4" id="test-examples">Test Examples</h3><a class="section-copy-link" href="#test-examples" data-copy-anchor="test-examples" aria-label="Copy link to Test Examples" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>

<div class="section-heading"><h5 id="profile-feature-restriction">Profile Feature Restriction</h5><a class="section-copy-link" href="#profile-feature-restriction" data-copy-anchor="profile-feature-restriction" aria-label="Copy link to Profile Feature Restriction" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>
<p class="text-muted small">Select different profiles to see how content gets filtered. Carve 0.2 renders a construct the profile refuses as text and lists it under violations; "On violation: Error" fails the render instead.</p>

<div class="row mb-4">
	<div class="col-md-6">
		<div class="section-heading"><h6 id="article-profile-test">Article Profile Test</h6><a class="section-copy-link" href="#article-profile-test" data-copy-anchor="article-profile-test" aria-label="Copy link to Article Profile Test" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>
		<p class="text-muted small">Select "Article" profile - all formatting except raw HTML blocks.</p>
		<pre class="bg-light p-2 border rounded"><code class="language-carve">= Full Formatting Works

*Bold*, /italic/, {=highlight=}, `code` - all allowed!

```=html
&lt;script&gt;alert('This raw block is filtered')&lt;/script&gt;
```

Tables, images, footnotes all work in article mode.</code></pre>
		<button type="button" class="btn btn-sm btn-outline-primary mt-1 try-example" data-profile="article"><i class="bi bi-play-fill"></i> Try this</button>
	</div>
	<div class="col-md-6">
		<div class="section-heading"><h6 id="comment-profile-test">Comment Profile Test</h6><a class="section-copy-link" href="#comment-profile-test" data-copy-anchor="comment-profile-test" aria-label="Copy link to Comment Profile Test" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>
		<p class="text-muted small">Select "Comment" profile - images, headings, and tables will be filtered.</p>
		<pre class="bg-light p-2 border rounded"><code class="language-carve">= This heading will be filtered

*Bold*, /italic/, {=highlight=}, 2{^10^} all allowed!

> Blockquotes and `code` work too.

![This image is not allowed](/img/cake.icon.png)

|= Tables |= Not |= Allowed |
| Cell | Cell | Cell |

[Links](https://example.com) work fine!</code></pre>
		<button type="button" class="btn btn-sm btn-outline-primary mt-1 try-example" data-profile="comment"><i class="bi bi-play-fill"></i> Try this</button>
	</div>
</div>

<div class="row mb-4">
	<div class="col-md-6">
		<div class="section-heading"><h6 id="minimal-profile-test">Minimal Profile Test</h6><a class="section-copy-link" href="#minimal-profile-test" data-copy-anchor="minimal-profile-test" aria-label="Copy link to Minimal Profile Test" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>
		<p class="text-muted small">Select "Minimal" profile - basic inline formatting, no links or highlights.</p>
		<pre class="bg-light p-2 border rounded"><code class="language-carve">*Bold*, /italic/, `code`, 2{^10^}, {+insert+}, {-delete-} work!

{=Highlights=} become plain text.

Links like [this](https://example.com) are filtered.</code></pre>
		<button type="button" class="btn btn-sm btn-outline-primary mt-1 try-example" data-profile="minimal"><i class="bi bi-play-fill"></i> Try this</button>
	</div>
	<div class="col-md-6">
		<div class="section-heading"><h6 id="raw-html-test">Raw HTML Test</h6><a class="section-copy-link" href="#raw-html-test" data-copy-anchor="raw-html-test" aria-label="Copy link to Raw HTML Test" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>
		<p class="text-muted small">Carve 0.2 renders raw HTML only when the host enables <code>rawHtml</code>; otherwise the inline span shows as text and the block as an HTML listing. Needs "No filter" and the debug-only "Raw" mode.</p>
		<pre class="bg-light p-2 border rounded"><code class="language-carve">Inline raw: `&lt;span style="color:red"&gt;red text&lt;/span&gt;`{=html}

Block raw HTML:

```=html
&lt;div class="alert alert-info"&gt;
  &lt;strong&gt;Note:&lt;/strong&gt; This is raw HTML!
&lt;/div&gt;
```</code></pre>
		<button type="button" class="btn btn-sm btn-outline-primary mt-1 try-example" data-profile="" data-raw="1"><i class="bi bi-play-fill"></i> Try this</button>
	</div>
</div>

<div class="section-heading"><h5 id="warnings-errors">Warnings &amp; Errors</h5><a class="section-copy-link" href="#warnings-errors" data-copy-anchor="warnings-errors" aria-label="Copy link to Warnings and Errors" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>
<p class="text-muted small">Click "Try this" to load examples with appropriate settings:</p>

<div class="row mb-4">
	<div class="col-md-6">
		<div class="section-heading"><h6 id="warning-example">Warning Example</h6><a class="section-copy-link" href="#warning-example" data-copy-anchor="warning-example" aria-label="Copy link to Warning Example" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>
		<p class="text-muted small">Loads with "Warnings" checkbox enabled. The unclosed fence runs to the end of the document and is reported as an error.</p>
		<pre class="bg-light p-2 border rounded"><code class="language-carve">[undefined link][missing-ref]

This has an undefined footnote[^missing].

```php
This code fence is never closed.</code></pre>
		<button type="button" class="btn btn-sm btn-outline-primary mt-1 try-example" data-profile="" data-warnings="1"><i class="bi bi-play-fill"></i> Try this</button>
	</div>
	<div class="col-md-6">
		<div class="section-heading"><h6 id="violation-error-example">Violation as Error Example</h6><a class="section-copy-link" href="#violation-error-example" data-copy-anchor="violation-error-example" aria-label="Copy link to Violation as Error Example" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>
		<p class="text-muted small">Loads the "Comment" profile with "On violation: Error": headings are not allowed there, so the render fails. </p>
		<pre class="bg-light p-2 border rounded"><code class="language-carve">= Headings are not allowed in comments

The rest of this comment is fine.</code></pre>
		<button type="button" class="btn btn-sm btn-outline-primary mt-1 try-example" data-profile="comment" data-filter-mode="error"><i class="bi bi-play-fill"></i> Try this</button>
	</div>
	<div class="col-md-6">
		<div class="section-heading"><h6 id="strict-mode-example">Strict Mode Example</h6><a class="section-copy-link" href="#strict-mode-example" data-copy-anchor="strict-mode-example" aria-label="Copy link to Strict Mode Example" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>
		<p class="text-muted small">Loads with "Strict" enabled and reports an unclosed code fence as an error. As with <code>carve render --strict</code>, any parse or render entry fails the render; the HTML is still shown.</p>
		<pre class="bg-light p-2 border rounded"><code class="language-carve">``` php
This code fence is never closed.</code></pre>
		<button type="button" class="btn btn-sm btn-outline-primary mt-1 try-example" data-profile="" data-strict="1"><i class="bi bi-play-fill"></i> Try this</button>
	</div>
</div>

<div class="card mb-3" id="include-library">
	<div class="card-header"><strong>Include Library</strong> <a class="section-copy-link" href="#include-library" data-copy-anchor="include-library" aria-label="Copy link to Include Library" title="Copy link"><i class="bi bi-link-45deg"></i></a></div>
	<div class="card-body">
		<p class="small text-muted">
			Includes are supplied by an application resolver. This demo reads predefined
			<code>library/...</code> targets from <code>config/carve_snippets.php</code>,
			but the same interface can load approved snippets from a database, CMS,
			object storage, or an online API. This is <strong>transclusion</strong>:
			see the <a href="https://markup-carve.github.io/carve/includes" target="_blank" rel="noopener">file-inclusion documentation</a>
			for the syntax, resolver contract, and safety limits.
			An include is a block of its own in Carve 0.2: <code>{{ ... }}</code> inside a sentence stays text.
		</p>
		<div class="table-responsive">
			<table class="table table-sm align-middle">
				<thead><tr><th>Path</th><th>Purpose</th></tr></thead>
				<tbody>
				<?php foreach ($carveSnippets as $path => $snippet) { ?>
					<tr><td><code><?= h($path) ?></code></td><td><?= h($snippet['title']) ?></td></tr>
				<?php } ?>
				</tbody>
			</table>
		</div>
		<pre class="bg-light p-2 border rounded"><code class="language-carve">= Reusable content

{{ library/intro.crv }}

== Included list

{{ library/features.crv }}

{{ library/chapter.crv @shift:auto }}

== A named region

{{ library/setup.crv @region:requirements }}

== Source as code

{{ library/server.js @region:start @code:js }}

== CSV data as a table

{table}
{{ library/plans.csv @code:csv }}</code></pre>
		<button type="button" class="btn btn-sm btn-outline-primary mt-1 try-example" data-profile="" data-warnings="1"><i class="bi bi-play-fill"></i> Try config includes</button>
	</div>
</div>

<hr class="mt-4">
<details class="small text-muted mb-3" id="enabled-extensions">
	<summary class="text-secondary" style="cursor: pointer;">Enabled extensions (on by default) <a class="section-copy-link" href="#enabled-extensions" data-copy-anchor="enabled-extensions" aria-label="Copy link to Enabled extensions" title="Copy link"><i class="bi bi-link-45deg"></i></a></summary>
	<div class="mt-2 ps-3 border-start">
		<p class="mb-2">
			This playground renders with a curated, safe set of
			<?= $this->Html->link('Carve extensions', ['action' => 'extensions']) ?>
			enabled by default. Most are no-ops until their syntax appears, so plain Carve is unaffected.
			Tick <strong>Disable extensions</strong> above to see pure spec output. The
			<?= $this->Html->link('extensions page', ['action' => 'extensions']) ?>
			lets you try each one individually. Colliding or context-specific extensions
			(TOC, Mermaid, Mentions, HeadingReference, ...) stay off here.
		</p>
		<dl class="row mb-0">
			<?php foreach ($enabledExtensions as $name => $description) { ?>
			<dt class="col-sm-4"><code><?= h($name) ?></code></dt>
			<dd class="col-sm-8"><?= h($description) ?></dd>
			<?php } ?>
		</dl>
	</div>
</details>

</div>

<?php $this->Html->scriptStart(['block' => true]); ?>
(function() {
	// CodeMirror when its bundle is present (`composer assets`), else the plain textarea.
	// The editor object mirrors the textarea members used below.
	const textarea = document.getElementById('carve-input');
	const editor = window.CarveEditor ? CarveEditor.create(textarea) : null;
	const input = editor || textarea;
	const outputRendered = document.getElementById('output-rendered');
	const outputSource = document.getElementById('output-source');
	const alertContainer = document.getElementById('alert-container');
	const loadingIndicator = document.getElementById('loading-indicator');
	const renderTime = document.getElementById('render-time');
	const optProfile = document.getElementById('opt-profile');
	const optFilterMode = document.getElementById('opt-filter-mode');
	const optSoftBreakBr = document.getElementById('opt-soft-break-br');
	const optWarnings = document.getElementById('opt-warnings');
	const optStrict = document.getElementById('opt-strict');
	const optDisableExt = document.getElementById('opt-disable-ext');
	const optRaw = document.getElementById('opt-raw');
	const viewRendered = document.getElementById('view-rendered');
	const viewSource = document.getElementById('view-source');
	const btnShare = document.getElementById('btn-share');

	let debounceTimer;
	let currentRequest;
	let lineOffsetsCache = null;

	function compress(str) {
		return btoa(encodeURIComponent(str).replace(/%([0-9A-F]{2})/g, (match, p1) => String.fromCharCode('0x' + p1)));
	}

	function decompress(str) {
		try {
			return decodeURIComponent(atob(str).split('').map(c => '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2)).join(''));
		} catch (e) {
			return null;
		}
	}

	function loadFromUrl() {
		const params = new URLSearchParams(window.location.search);
		const encoded = params.get('d');
		if (encoded) {
			const decoded = decompress(encoded);
			if (decoded) {
				input.value = decoded;
			}
		}
		if (params.get('profile')) optProfile.value = params.get('profile');
		// Old share links may carry the 0.1 `strip` mode, which 0.2 no longer has.
		if (params.get('filter_mode') === 'error') optFilterMode.value = 'error';
		if (params.get('soft_break_br') === '1') optSoftBreakBr.checked = true;
		if (params.get('warnings') === '1') optWarnings.checked = true;
		if (params.get('strict') === '1') optStrict.checked = true;
		if (params.get('disable_ext') === '1') optDisableExt.checked = true;
	}

	function getShareUrl() {
		const url = new URL(window.location.href.split('?')[0]);
		url.searchParams.set('d', compress(input.value));
		if (optProfile.value) url.searchParams.set('profile', optProfile.value);
		if (optFilterMode.value !== 'to_text') url.searchParams.set('filter_mode', optFilterMode.value);
		if (optSoftBreakBr.checked) url.searchParams.set('soft_break_br', '1');
		if (optWarnings.checked) url.searchParams.set('warnings', '1');
		if (optStrict.checked) url.searchParams.set('strict', '1');
		if (optDisableExt.checked) url.searchParams.set('disable_ext', '1');
		return url.toString();
	}

	function copyToClipboard(text) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			return navigator.clipboard.writeText(text);
		}
		// Fallback for HTTP
		const textarea = document.createElement('textarea');
		textarea.value = text;
		textarea.style.position = 'fixed';
		textarea.style.opacity = '0';
		document.body.appendChild(textarea);
		textarea.select();
		try {
			document.execCommand('copy');
			document.body.removeChild(textarea);
			return Promise.resolve();
		} catch (e) {
			document.body.removeChild(textarea);
			return Promise.reject(e);
		}
	}

	document.querySelectorAll('[data-copy-anchor]').forEach(link => {
		const originalLabel = link.getAttribute('aria-label');
		let resetTimer;
		link.addEventListener('click', function(event) {
			event.preventDefault();
			event.stopPropagation();
			const url = new URL(window.location.href);
			url.hash = this.dataset.copyAnchor;
			if (window.location.hash !== url.hash) {
				window.history.pushState(null, '', url);
			}
			document.getElementById(this.dataset.copyAnchor).scrollIntoView();
			copyToClipboard(url.toString()).then(() => {
				const icon = this.querySelector('i');
				clearTimeout(resetTimer);
				icon.className = 'bi bi-check';
				this.title = 'Copied!';
				this.setAttribute('aria-label', 'Link copied');
				resetTimer = setTimeout(() => {
					icon.className = 'bi bi-link-45deg';
					this.title = 'Copy link';
					this.setAttribute('aria-label', originalLabel);
				}, 1500);
			});
		});
	});

	function share() {
		const url = getShareUrl();
		copyToClipboard(url).then(() => {
			const originalHtml = btnShare.innerHTML;
			btnShare.innerHTML = '<i class="bi bi-check"></i> Copied!';
			btnShare.classList.remove('btn-outline-primary');
			btnShare.classList.add('btn-success');
			setTimeout(() => {
				btnShare.innerHTML = originalHtml;
				btnShare.classList.remove('btn-success');
				btnShare.classList.add('btn-outline-primary');
			}, 2000);
		}).catch(() => {
			prompt('Copy this URL:', url);
		});
	}

	function convert() {
		// Text may have been set programmatically (example load, share
		// restore) without an 'input' event; drop the line-offset cache.
		lineOffsetsCache = null;
		clearTimeout(debounceTimer);
		debounceTimer = setTimeout(doConvert, 150);
	}

	function doConvert() {
		if (currentRequest) {
			currentRequest.abort();
		}

		loadingIndicator.style.transition = 'none';
		loadingIndicator.style.opacity = '1';

		const controller = new AbortController();
		currentRequest = controller;

		const formData = new FormData();
		formData.append('carve', editor ? editor.renderValue : input.value);
		formData.append('profile', optProfile.value);
		formData.append('filter_mode', optFilterMode.value);
		formData.append('soft_break_br', optSoftBreakBr.checked ? '1' : '0');
		formData.append('warnings', optWarnings.checked ? '1' : '0');
		formData.append('strict', optStrict.checked ? '1' : '0');
		formData.append('disable_ext', optDisableExt.checked ? '1' : '0');
		formData.append('raw', optRaw && optRaw.checked ? '1' : '0');

		fetch('<?= $this->Url->build(['action' => 'convert']) ?>', {
			method: 'POST',
			body: formData,
			signal: controller.signal,
			headers: {
				'X-Requested-With': 'XMLHttpRequest'
			}
		})
		.then(response => response.json())
		.then(data => {
			currentRequest = null;
			loadingIndicator.style.transition = 'opacity 0.8s';
			loadingIndicator.style.opacity = '0';
			alertContainer.innerHTML = '';

			if (data.error) {
				alertContainer.innerHTML = '<div class="alert alert-danger py-2"><strong>Error:</strong> ' + escapeHtml(data.error) + '</div>';
			}

			if (data.warnings && data.warnings.length > 0) {
				let warningHtml = '<div class="alert alert-warning py-2"><strong>Warnings:</strong><ul class="mb-0 ps-3">';
				data.warnings.forEach(function(w) {
					warningHtml += '<li>' + escapeHtml(w.message)
						+ ' <span class="text-muted small">(' + escapeHtml(findingWhere(w)) + ', <code>' + escapeHtml(w.rule) + '</code>)</span></li>';
				});
				warningHtml += '</ul></div>';
				alertContainer.innerHTML += warningHtml;
			}

			// Lint is its own pass: the document is valid, so no parse warning
			// fires - it just renders as something the author did not mean.
			// Covers Markdown habits, ignored semantic attribute values,
			// retired spellings and template tags read as comments.
			if (data.lint && data.lint.length > 0) {
				let lintHtml = '<div class="alert alert-primary py-2"><strong><i class="bi bi-magic"></i> Lint:</strong> valid Carve, but likely not what was meant.<ul class="mb-0 ps-3 mt-1">';
				data.lint.forEach(function(l) {
					lintHtml += '<li>' + escapeHtml(l.message)
						+ ' <span class="text-muted small">(' + escapeHtml(findingWhere(l)) + ', <code>' + escapeHtml(l.rule) + '</code>)</span></li>';
				});
				lintHtml += '</ul></div>';
				alertContainer.innerHTML += lintHtml;
			}

			if (data.violations && data.violations.length > 0) {
				let violationHtml = '<details class="alert alert-info py-2"><summary style="cursor: pointer;"><strong>Profile Violations:</strong> ' + data.violations.length + ' construct(s) not allowed by the profile.</summary><ul class="mb-0 ps-3 mt-2">';
				data.violations.forEach(function(v) {
					violationHtml += '<li>' + escapeHtml(v.message) + ' <span class="text-muted small">(<code>' + escapeHtml(v.reason) + '</code>)</span></li>';
				});
				violationHtml += '</ul></details>';
				alertContainer.innerHTML += violationHtml;
			}

			if (data.dependencies && data.dependencies.length > 0) {
				let dependencyHtml = '<details class="alert alert-secondary py-2"><summary style="cursor: pointer;"><strong>Includes:</strong> ' + data.dependencies.length + ' target(s)</summary><ul class="mb-0 ps-3 mt-2">';
				data.dependencies.forEach(function(dependency) {
					dependencyHtml += '<li><code>' + escapeHtml(dependency.target) + '</code> - ' + (dependency.resolved ? 'resolved' : 'unresolved') + '</li>';
				});
				dependencyHtml += '</ul></details>';
				alertContainer.innerHTML += dependencyHtml;
			}

			const renderedScrollTop = outputRendered.scrollTop;
			outputRendered.innerHTML = data.html || '<span class="text-muted">Enter some Carve markup...</span>';
			if (window.mathRender) {
				window.mathRender(outputRendered);
			}
			if (window.chartRender) {
				window.chartRender(outputRendered);
			}
			if (window.spoilerWire) {
				window.spoilerWire(outputRendered);
			}
			// The scroll-sync anchors are an internal aid; keep the displayed
		// HTML source clean of them.
		outputSource.querySelector('code').textContent = (data.html || '').replace(/ data-source-line="\d+"/g, '');

			if (data.ms !== null && data.ms !== undefined) {
				renderTime.textContent = '⚡ ' + data.ms + ' ms · ' + (data.bytes || 0) + ' B';
				renderTime.style.display = '';
			} else {
				renderTime.style.display = 'none';
			}

			// Highlight code blocks. Skip blocks carrying CodeCallouts bubbles:
			// hljs rebuilds the code element's innerHTML from its textContent and
			// would strip the <b class="callout"> markers, so leave those plain.
			outputRendered.querySelectorAll('pre code').forEach(el => {
				if (el.querySelector('b.callout')) {
					return;
				}
				if (window.carveRenderLanguageDiff && window.carveRenderLanguageDiff(el)) {
					return;
				}
				el.removeAttribute('data-highlighted');
				hljs.highlightElement(el);
			});
			if (window.carveDecorateCodeBlocks) {
				window.carveDecorateCodeBlocks(outputRendered);
			}
			// Restore last because rendering and decoration change the pane's height.
			setScrollTop(outputRendered, renderedScrollTop);
		})
		.catch(err => {
			loadingIndicator.style.transition = 'opacity 0.8s';
			loadingIndicator.style.opacity = '0';
			if (err.name !== 'AbortError') {
				console.error('Conversion error:', err);
			}
		});
	}

	// A finding inside an included file has no line in the editor source.
	function findingWhere(finding) {
		if (finding.line === null || finding.line === undefined) {
			return finding.file ? 'in ' + finding.file : 'in an included file';
		}

		return 'line ' + finding.line + (finding.column ? ':' + finding.column : '');
	}

	function escapeHtml(text) {
		const div = document.createElement('div');
		div.textContent = text;
		return div.innerHTML;
	}

	function updateView() {
		if (viewSource.checked) {
			outputRendered.classList.add('d-none');
			outputSource.classList.remove('d-none');
		} else {
			outputRendered.classList.remove('d-none');
			outputSource.classList.add('d-none');
		}
	}

	input.addEventListener('input', convert);
	textarea.addEventListener('keydown', function(e) {
		if (e.key === 'Tab') {
			e.preventDefault();
			const start = input.selectionStart;
			const end = input.selectionEnd;
			const text = input.value;

			// Find line boundaries for the selection
			let lineStart = start;
			while (lineStart > 0 && text[lineStart - 1] !== '\n') lineStart--;

			let lineEnd = end;
			while (lineEnd < text.length && text[lineEnd] !== '\n') lineEnd++;

			// Get selected lines
			const block = text.substring(lineStart, lineEnd);
			const lines = block.split('\n');

			let modified;
			if (e.shiftKey) {
				// Shift+Tab: unindent
				modified = lines.map(line => line.startsWith('  ') ? line.substring(2) : line);
			} else {
				// Tab: indent
				modified = lines.map(line => '  ' + line);
			}

			const newBlock = modified.join('\n');
			const diff = newBlock.length - block.length;

			input.value = text.substring(0, lineStart) + newBlock + text.substring(lineEnd);
			input.selectionStart = lineStart;
			input.selectionEnd = lineEnd + diff;
			convert();
		}
	});
	optProfile.addEventListener('change', convert);
	optFilterMode.addEventListener('change', convert);
	optSoftBreakBr.addEventListener('change', convert);
	optWarnings.addEventListener('change', convert);
	optStrict.addEventListener('change', convert);
	optDisableExt.addEventListener('change', convert);
	if (optRaw) optRaw.addEventListener('change', convert);
	viewRendered.addEventListener('change', updateView);
	viewSource.addEventListener('change', updateView);
	btnShare.addEventListener('click', share);

	// Scroll sync between the editor and the visible output pane.
	//
	// The rendered pane carries `data-source-line` anchors (1-based source
	// lines, stamped by the converter's sourceLines option). Editor <->
	// rendered sync maps the viewport top through those anchors and
	// interpolates between them, so blocks line up exactly instead of
	// drifting like pure percentage sync. The HTML source pane has no
	// anchors and keeps proportional sync as fallback (as does the rendered
	// pane when no anchors are present, e.g. on an error).
	function activeOutput() {
		return outputSource.classList.contains('d-none') ? outputRendered : outputSource;
	}

	// Visual y offset of each source line start inside the (optionally soft-wrapping)
	// textarea, measured via a hidden mirror element. offsets[i] = top of
	// 0-based line i; one sentinel entry past the end. Cached until the text
	// or layout changes (`lineOffsetsCache`, declared with the other state).
	function lineOffsets() {
		if (editor) {
			return editor.lineTops();
		}
		if (lineOffsetsCache) {
			return lineOffsetsCache;
		}
		const cs = getComputedStyle(input);
		const mirror = document.createElement('div');
		mirror.style.position = 'absolute';
		mirror.style.visibility = 'hidden';
		mirror.style.left = '-9999px';
		mirror.style.top = '0';
		mirror.style.boxSizing = 'border-box';
		mirror.style.width = input.clientWidth + 'px';
		if (input.getAttribute('wrap') === 'off') {
			mirror.style.whiteSpace = 'pre';
		} else {
			mirror.style.whiteSpace = 'pre-wrap';
			mirror.style.overflowWrap = 'break-word';
		}
		for (const prop of ['fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'letterSpacing', 'tabSize', 'paddingLeft', 'paddingRight']) {
			mirror.style[prop] = cs[prop];
		}
		const lines = input.value.split('\n');
		for (const line of lines) {
			const div = document.createElement('div');
			div.textContent = line !== '' ? line : ' ';
			mirror.appendChild(div);
		}
		document.body.appendChild(mirror);
		const paddingTop = parseFloat(cs.paddingTop) || 0;
		const offsets = Array.from(mirror.children, el => el.offsetTop + paddingTop);
		offsets.push(mirror.offsetHeight + paddingTop);
		document.body.removeChild(mirror);
		lineOffsetsCache = offsets;
		return offsets;
	}
	input.addEventListener('input', () => {
		lineOffsetsCache = null;
	});
	window.addEventListener('resize', () => {
		lineOffsetsCache = null;
	});

	const btnWrap = document.getElementById('btn-wrap');
	function setWrap(on) {
		input.setAttribute('wrap', on ? 'soft' : 'off');
		btnWrap.classList.toggle('active', on);
		btnWrap.setAttribute('aria-pressed', on ? 'true' : 'false');
		lineOffsetsCache = null;
	}
	try {
		setWrap(localStorage.getItem('carve-editor-wrap') === '1');
	} catch (e) {
		setWrap(false);
	}
	btnWrap.addEventListener('click', () => {
		const on = input.getAttribute('wrap') === 'off';
		setWrap(on);
		try {
			localStorage.setItem('carve-editor-wrap', on ? '1' : '0');
		} catch (e) {
		}
	});

	const btnFormat = document.getElementById('btn-format');
	const optAlignTables = document.getElementById('opt-align-tables');
	try {
		optAlignTables.checked = localStorage.getItem('carve-editor-align-tables') === '1';
	} catch (e) {
	}
	optAlignTables.addEventListener('change', () => {
		try {
			localStorage.setItem('carve-editor-align-tables', optAlignTables.checked ? '1' : '0');
		} catch (e) {
		}
	});

	// Same line and column as before, clamped to the new text.
	function samePosition(prev, next, pos) {
		const before = prev.slice(0, pos);
		const line = before.split('\n').length - 1;
		const column = pos - (before.lastIndexOf('\n') + 1);
		const lines = next.split('\n');
		const target = Math.min(line, lines.length - 1);
		let offset = 0;
		for (let i = 0; i < target; i++) {
			offset += lines[i].length + 1;
		}
		return offset + Math.min(column, lines[target].length);
	}

	function replaceSource(next) {
		const prev = input.value;
		const pos = samePosition(prev, next, input.selectionStart);
		if (editor && editor.view) {
			let start = 0;
			while (start < prev.length && start < next.length && prev[start] === next[start]) start++;
			let endPrev = prev.length;
			let endNext = next.length;
			while (endPrev > start && endNext > start && prev[endPrev - 1] === next[endNext - 1]) {
				endPrev--;
				endNext--;
			}
			// Own userEvent: CodeMirror history never merges it into adjacent typing, so one Ctrl+Z reverts the format.
			editor.view.dispatch({
				changes: {from: start, to: endPrev, insert: next.slice(start, endNext)},
				selection: {anchor: pos},
				userEvent: 'input.format',
				scrollIntoView: true,
			});
			editor.focus();
			return;
		}
		textarea.focus();
		textarea.select();
		// insertText keeps the native undo stack; fall back to a plain assignment where it is unsupported.
		if (!document.execCommand('insertText', false, next)) {
			textarea.value = next;
		}
		textarea.setSelectionRange(pos, pos);
		convert();
	}

	const formatHint = document.getElementById('format-hint');
	function showFormatHint(text, isError) {
		formatHint.textContent = text;
		formatHint.title = text;
		formatHint.classList.toggle('text-danger', isError);
		formatHint.classList.toggle('text-muted', !isError);
	}
	input.addEventListener('input', () => {
		showFormatHint('', false);
	});

	btnFormat.addEventListener('click', () => {
		const submitted = input.value;
		const formData = new FormData();
		formData.append('carve', submitted);
		formData.append('alignTables', optAlignTables.checked ? '1' : '0');
		btnFormat.disabled = true;
		fetch('<?= $this->Url->build(['action' => 'format']) ?>', {
			method: 'POST',
			body: formData,
			headers: {
				'X-Requested-With': 'XMLHttpRequest'
			}
		})
		.then(response => response.json())
		.then(data => {
			if (data.error) {
				showFormatHint('format failed: ' + data.error, true);
				return;
			}
			// Typed while the request was in flight: drop the stale result.
			if (input.value !== submitted) {
				return;
			}
			if (data.carve === submitted) {
				showFormatHint('already formatted', false);
				return;
			}
			replaceSource(data.carve);
			// After the replace: its own input event clears the hint.
			showFormatHint('formatted', false);
		})
		.catch(() => {
			showFormatHint('format failed: the request did not complete', true);
		})
		.finally(() => {
			btnFormat.disabled = false;
		});
	});

	const workspace = document.getElementById('carve-workspace');
	const btnFullscreen = document.getElementById('btn-fullscreen');
	function setFullscreen(on) {
		workspace.classList.toggle('carve-fullscreen', on);
		document.body.classList.toggle('carve-fullscreen-open', on);
		btnFullscreen.classList.toggle('active', on);
		btnFullscreen.setAttribute('aria-pressed', on ? 'true' : 'false');
		btnFullscreen.querySelector('i').className = on ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
		lineOffsetsCache = null;
	}
	btnFullscreen.addEventListener('click', () => {
		setFullscreen(!workspace.classList.contains('carve-fullscreen'));
	});
	document.addEventListener('keydown', e => {
		if (e.key === 'Escape' && workspace.classList.contains('carve-fullscreen') && !document.querySelector('.dropdown-menu.show')) {
			setFullscreen(false);
		}
	});

	// Monotonic (line, top) anchor points in the rendered pane, in scroll
	// coordinates, with a sentinel point for the end of the document.
	function anchorPoints() {
		const paneTop = outputRendered.getBoundingClientRect().top;
		const points = [];
		outputRendered.querySelectorAll('[data-source-line]').forEach(el => {
			const line = parseInt(el.getAttribute('data-source-line'), 10);
			if (isNaN(line)) {
				return;
			}
			const top = el.getBoundingClientRect().top - paneTop + outputRendered.scrollTop;
			const last = points[points.length - 1];
			if (!last || (line > last.line && top >= last.top)) {
				points.push({line: line, top: top});
			}
		});
		if (!points.length) {
			return null;
		}
		if (points[0].line > 1) {
			points.unshift({line: 1, top: 0});
		}
		const totalLines = input.value.split('\n').length;
		points.push({
			line: totalLines + 1,
			top: Math.max(outputRendered.scrollHeight, points[points.length - 1].top),
		});
		return points;
	}

	// Fractional 1-based source line at the top of the editor viewport.
	function editorTopLine() {
		const offsets = lineOffsets();
		const y = input.scrollTop;
		let lo = 0;
		let hi = offsets.length - 2;
		while (lo < hi) {
			const mid = (lo + hi + 1) >> 1;
			if (offsets[mid] <= y) {
				lo = mid;
			} else {
				hi = mid - 1;
			}
		}
		const span = offsets[lo + 1] - offsets[lo];
		return lo + 1 + (span > 0 ? Math.max(0, y - offsets[lo]) / span : 0);
	}

	function clampScroll(el, top) {
		return Math.max(0, Math.min(top, el.scrollHeight - el.clientHeight));
	}

	// Offsets we wrote ourselves. The `scroll` event they produce is an echo, not a user
	// gesture, and must not be synced back. Matching by value instead of by a timer works
	// no matter which frame the engine dispatches the event in; the tolerance covers
	// engines that keep fractional offsets while others round to integers.
	const expectedScroll = new WeakMap();

	function setScrollTop(el, top) {
		const next = clampScroll(el, top);
		if (Math.abs(el.scrollTop - next) < 1) {
			// A sub-pixel write still fires `scroll` in some engines, which is enough to
			// keep an echo loop alive on its own.
			return;
		}
		expectedScroll.set(el, next);
		el.scrollTop = next;
	}

	function isEcho(el) {
		const expected = expectedScroll.get(el);
		if (expected === undefined) {
			return false;
		}
		// Consumed either way: a write whose echo never arrived (the engine coalesced it,
		// or a re-render clamped the offset) must not swallow a later real gesture that
		// happens to land on the same offset.
		expectedScroll.delete(el);

		return Math.abs(el.scrollTop - expected) < 1;
	}

	function syncProportional(from, to) {
		const range = from.scrollHeight - from.clientHeight;
		const ratio = range > 0 ? from.scrollTop / range : 0;
		setScrollTop(to, ratio * (to.scrollHeight - to.clientHeight));
	}

	function syncEditorToRendered() {
		const points = anchorPoints();
		if (!points) {
			syncProportional(input, outputRendered);

			return;
		}
		const line = editorTopLine();
		let i = 0;
		while (i < points.length - 2 && points[i + 1].line <= line) {
			i++;
		}
		const a = points[i];
		const b = points[i + 1];
		const frac = b.line > a.line ? Math.max(0, Math.min(1, (line - a.line) / (b.line - a.line))) : 0;
		setScrollTop(outputRendered, a.top + frac * (b.top - a.top));
	}

	function syncRenderedToEditor() {
		const points = anchorPoints();
		if (!points) {
			syncProportional(outputRendered, input);

			return;
		}
		const y = outputRendered.scrollTop;
		let i = 0;
		while (i < points.length - 2 && points[i + 1].top <= y) {
			i++;
		}
		const a = points[i];
		const b = points[i + 1];
		const frac = b.top > a.top ? Math.max(0, Math.min(1, (y - a.top) / (b.top - a.top))) : 0;
		const line = a.line + frac * (b.line - a.line);
		const offsets = lineOffsets();
		const idx = Math.max(0, Math.min(offsets.length - 2, Math.floor(line - 1)));
		const lineFrac = Math.max(0, Math.min(1, line - 1 - idx));
		setScrollTop(input, offsets[idx] + lineFrac * (offsets[idx + 1] - offsets[idx]));
	}

	// Only the pane the user is actually driving may push the other one. Without this a
	// single stray echo is enough to start the two panes pushing each other indefinitely.
	let scrollOwner = null;

	function claimScroll(el) {
		scrollOwner = el;
	}

	[input, outputRendered, outputSource].forEach(el => {
		el.addEventListener('pointerenter', () => claimScroll(el));
		el.addEventListener('wheel', () => claimScroll(el), {passive: true});
		el.addEventListener('touchstart', () => claimScroll(el), {passive: true});
	});
	// Typing moves the caret and scrolls the textarea, which must keep driving the preview
	// even while the pointer rests over the preview pane.
	input.addEventListener('focus', () => claimScroll(input));
	input.addEventListener('keydown', () => claimScroll(input));

	function syncScroll(from) {
		if (isEcho(from)) {
			return;
		}
		if (scrollOwner && scrollOwner !== from) {
			return;
		}
		if (from === input) {
			const target = activeOutput();
			if (target === outputRendered) {
				syncEditorToRendered();
			} else {
				syncProportional(input, outputSource);
			}
		} else if (from === outputRendered) {
			syncRenderedToEditor();
		} else {
			syncProportional(outputSource, input);
		}
	}

	input.addEventListener('scroll', () => syncScroll(input));
	outputRendered.addEventListener('scroll', () => syncScroll(outputRendered));

	// Cursor-follow: outline the rendered block whose source range contains
	// the caret (deepest anchor starting at or before the caret line).
	function caretLine() {
		return input.value.slice(0, input.selectionStart).split('\n').length;
	}
	function highlightCaretBlock() {
		const line = caretLine();
		// Pick by LARGEST anchor line at or before the caret, not by DOM
		// order: the footnotes section renders at the bottom with
		// mid-document source lines and would otherwise win for every
		// caret position past the footnote definition.
		let target = null;
		let bestLine = -1;
		outputRendered.querySelectorAll('[data-source-line]').forEach(el => {
			const l = parseInt(el.getAttribute('data-source-line'), 10);
			if (!isNaN(l) && l <= line && l >= bestLine) {
				bestLine = l;
				target = el;
			}
		});
		outputRendered.querySelectorAll('.pos-active').forEach(el => el.classList.remove('pos-active'));
		if (target) {
			target.classList.add('pos-active');
		}
	}
	['keyup', 'click', 'focus'].forEach(ev => input.addEventListener(ev, highlightCaretBlock));

	// Click a rendered block to jump the editor caret to its source line.
	outputRendered.addEventListener('click', (e) => {
		// Leave native interactive controls (details/summary toggles,
		// checkboxes, copy buttons, ...) fully functional - no caret jump.
		if (e.target.closest('summary, input, button, select, textarea, label, audio, video')) {
			return;
		}
		// Only links need their default cancelled, so they don't navigate
		// away from the playground; the click still jumps the caret.
		if (e.target.closest('a')) {
			e.preventDefault();
		}
		const el = e.target.closest('[data-source-line]');
		if (!el) {
			return;
		}
		const line = parseInt(el.getAttribute('data-source-line'), 10);
		const lines = input.value.split('\n');
		if (isNaN(line) || line > lines.length) {
			return;
		}
		const pos = lines.slice(0, line - 1).join('\n').length + (line > 1 ? 1 : 0);
		input.focus();
		input.setSelectionRange(pos, pos);
		const offsets = lineOffsets();
		setScrollTop(input, (offsets[line - 1] || 0) - input.clientHeight / 3);
		highlightCaretBlock();
	});

	outputSource.addEventListener('scroll', () => syncScroll(outputSource));

	// Toolbar functionality
	document.getElementById('carve-toolbar').addEventListener('click', function(e) {
		const btn = e.target.closest('button');
		if (!btn) return;

		if (btn.id === 'btn-wrap' || btn.id === 'btn-fullscreen' || btn.id === 'btn-format') return;
		if (btn.id === 'toggle-more') {
			const more = document.getElementById('toolbar-more');
			more.classList.toggle('d-none');
			btn.classList.toggle('active', !more.classList.contains('d-none'));
			return;
		}
		// Let Bootstrap handle the heading-level dropdown opener itself.
		if (btn.classList.contains('dropdown-toggle')) return;

		const pos = input.selectionStart;
		const end = input.selectionEnd;
		const text = input.value;
		const selected = text.substring(pos, end);

		// Helper to get newline prefix needed for block elements
		function getBlockPrefix() {
			if (pos === 0) return '';
			const beforeCursor = text.substring(0, pos);
			const lastNewline = beforeCursor.lastIndexOf('\n');
			const currentLine = beforeCursor.substring(lastNewline + 1);
			// Check if there's a blank line before cursor (two newlines in a row)
			if (pos >= 2 && text[pos - 1] === '\n' && text[pos - 2] === '\n') return '';
			// At start of file after nothing
			if (currentLine === '' && lastNewline === -1) return '';
			// Current line is empty (we're on a blank line)
			if (currentLine === '') return '\n';
			// We're at end of a line with content, need blank line
			return '\n\n';
		}

		if (btn.dataset.wrap) {
			// Wrap selection with markers (e.g., *bold*, /italic/)
			const wrapStart = btn.dataset.wrap;
			const wrapEnd = btn.dataset.wrapEnd || wrapStart;
			const newText = wrapStart + selected + wrapEnd;
			input.value = text.substring(0, pos) + newText + text.substring(end);
			input.selectionStart = pos + wrapStart.length;
			input.selectionEnd = pos + wrapStart.length + selected.length;
		} else if (btn.dataset.block) {
			// Insert block element (e.g., code block, hr)
			const blockPrefix = getBlockPrefix();
			const insertText = btn.dataset.block.replace(/\\n/g, '\n');
			input.value = text.substring(0, pos) + blockPrefix + insertText + text.substring(end);
			const cursorOffset = btn.dataset.cursor ? parseInt(btn.dataset.cursor) : 0;
			input.selectionStart = input.selectionEnd = pos + blockPrefix.length + insertText.length + cursorOffset;
		} else if (btn.dataset.prefix) {
			// Add prefix to line (e.g., # heading, > quote)
			const blockPrefix = getBlockPrefix();
			input.value = text.substring(0, pos) + blockPrefix + btn.dataset.prefix + text.substring(end);
			input.selectionStart = input.selectionEnd = pos + blockPrefix.length + btn.dataset.prefix.length;
		} else if (btn.dataset.action === 'link' || btn.dataset.action === 'image') {
			// Show modal for link/image insertion
			showInsertModal(btn.dataset.action, selected, pos, end);
			return; // Don't call convert yet
		} else if (btn.dataset.action === 'table') {
			// Insert table template
			const blockPrefix = getBlockPrefix();
			const table = '|= Header 1 |= Header 2 |\n| Cell 1    | Cell 2    |\n';
			input.value = text.substring(0, pos) + blockPrefix + table + text.substring(end);
			input.selectionStart = pos + blockPrefix.length + 3;
			input.selectionEnd = pos + blockPrefix.length + 10;
		}

		input.focus();
		convert();
	});

	// Modal for link/image insertion
	const insertModal = new bootstrap.Modal(document.getElementById('insertModal'));
	const insertModalEl = document.getElementById('insertModal');
	const insertText = document.getElementById('insertText');
	const insertUrl = document.getElementById('insertUrl');
	const insertConfirm = document.getElementById('insertConfirm');
	let insertMode = null;
	let insertPos = 0;
	let insertEnd = 0;

	function showInsertModal(mode, selected, pos, end) {
		insertMode = mode;
		insertPos = pos;
		insertEnd = end;

		document.getElementById('insertModalTitle').textContent = mode === 'link' ? 'Insert Link' : 'Insert Image';
		document.getElementById('insertTextLabel').textContent = mode === 'link' ? 'Link text' : 'Alt text';
		document.getElementById('insertTextHint').textContent = mode === 'link' ? 'Optional - leave empty for auto-link' : '';
		insertText.value = selected || '';
		insertUrl.value = mode === 'image' ? '/img/cake.icon.png' : '';
		insertModal.show();

		insertModalEl.addEventListener('shown.bs.modal', function onShown() {
			insertUrl.focus();
			insertUrl.select();
			insertModalEl.removeEventListener('shown.bs.modal', onShown);
		});
	}

	insertConfirm.addEventListener('click', doInsert);
	insertUrl.addEventListener('keydown', function(e) {
		if (e.key === 'Enter') doInsert();
	});

	function doInsert() {
		const text = input.value;
		const linkText = insertText.value;
		const url = insertUrl.value || '#';
		let markup;
		if (insertMode === 'link') {
			markup = linkText ? '[' + linkText + '](' + url + ')' : '<' + url + '>';
		} else {
			markup = '![' + (linkText || 'image') + '](' + url + ')';
		}

		input.value = text.substring(0, insertPos) + markup + text.substring(insertEnd);
		input.selectionStart = input.selectionEnd = insertPos + markup.length;
		insertModal.hide();
		input.focus();
		convert();
	}

	// Highlight Carve example code blocks
	document.querySelectorAll('pre code.language-carve').forEach(el => {
		hljs.highlightElement(el);
	});

	// "Try this" buttons for examples
	document.querySelectorAll('.try-example').forEach(btn => {
		btn.addEventListener('click', function() {
			const code = this.previousElementSibling.querySelector('code');
			if (code) {
				input.value = code.textContent;

				// Apply settings from data attributes
				if (this.dataset.profile !== undefined) {
					optProfile.value = this.dataset.profile;
				}
				if (this.dataset.warnings === '1') {
					optWarnings.checked = true;
				} else {
					optWarnings.checked = false;
				}
				optFilterMode.value = this.dataset.filterMode === 'error' ? 'error' : 'to_text';
				optStrict.checked = this.dataset.strict === '1';
				if (optRaw && this.dataset.raw === '1') {
					optRaw.checked = true;
				} else if (optRaw) {
					optRaw.checked = false;
				}

				input.scrollIntoView({ behavior: 'smooth', block: 'center' });
				convert();
			}
		});
	});

	// Load from URL if shared, then convert
	loadFromUrl();
	convert();
})();
<?php $this->Html->scriptEnd(); ?>
