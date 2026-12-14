<?php // BEGIN PHP
$websitekey=basename(__DIR__);
if (! defined('USEDOLIBARRSERVER') && ! defined('USEDOLIBARREDITOR')) { require_once __DIR__.'/master.inc.php'; } // Load env if not already loaded
require_once DOL_DOCUMENT_ROOT.'/core/lib/website.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/website.inc.php';
ob_start();

if (! headers_sent()) {	/* because file is included inline when in edit mode and we don't want warning */
	header('Cache-Control: max-age=3600, public, must-revalidate');
	header('Content-type: text/css');
}
// END PHP ?>
@charset "UTF-8";

.bodywebsite {
	--dc-color-primary: #2563EB;
	--dc-color-primary-hover: #1D4ED8;
	--dc-color-ink: #111827;
	--dc-color-muted: #4B5563;
	--dc-color-border: #E5E7EB;
	--dc-container: 1240px;
	margin: 0;
	color: var(--dc-color-ink);
	font-family: Inter, system-ui, sans-serif;
}

.bodywebsite .dc-header {
	border-block-end: 1px solid var(--dc-color-border);
	padding-block: 16px;
	padding-inline: 24px;
}

.bodywebsite .dc-container {
	max-inline-size: var(--dc-container);
	margin-inline: auto;
	padding-inline: 24px;
}

.bodywebsite .dc-button {
	display: inline-block;
	padding: 12px 20px;
	border-radius: 12px;
	background: var(--dc-color-primary);
	color: #fff;
	text-decoration: none;
}

.bodywebsite .dc-button:hover {
	background: var(--dc-color-primary-hover);
}
<?php // BEGIN PHP
$tmp = ob_get_contents(); ob_end_clean(); dolWebsiteOutput($tmp, "css");
// END PHP
