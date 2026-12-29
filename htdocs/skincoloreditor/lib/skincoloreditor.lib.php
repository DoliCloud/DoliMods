<?php
/**
 * \file    htdocs/skincoloreditor/lib/skincoloreditor.lib.php
 * \ingroup skincoloreditor
 * \brief   Common functions for the SkinColorEditor module.
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';

/**
 * Prepare the tab header shared by the admin pages.
 *
 * @return array<int, array{0: string, 1: string, 2: string}> List of tabs with URL, label and code.
 */
function skincoloreditorAdminPrepareHead()
{
	global $conf, $langs;

	$langs->load('skincoloreditor@skincoloreditor');

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath('/skincoloreditor/admin/quickeditor.php', 1);
	$head[$h][1] = $langs->trans('ColorEditor');
	$head[$h][2] = 'fasteditor';
	$h++;

	$head[$h][0] = dol_buildpath('/skincoloreditor/admin/advancededitor.php', 1);
	$head[$h][1] = $langs->trans('SkinColorEditorAdvancedEditor');
	$head[$h][2] = 'advancededitor';
	$h++;

	$head[$h][0] = dol_buildpath('/skincoloreditor/admin/about.php', 1);
	$head[$h][1] = $langs->trans('About');
	$head[$h][2] = 'about';
	$h++;

	complete_head_from_modules($conf, $langs, null, $head, $h, 'skincoloreditor@skincoloreditor');
	complete_head_from_modules($conf, $langs, null, $head, $h, 'skincoloreditor@skincoloreditor', 'remove');

	return $head;
}

/**
 * Get the color settings edited by the module.
 *
 * @return array<string, string> Map of constant names to their translation keys.
 */
function skincoloreditorGetColorFields()
{
	return array(
		'THEME_ELDY_BACKTABCARD1' => 'SelectTabColor',
		'THEME_ELDY_BACKBODY' => 'BackgroundColor',
		'THEME_ELDY_TOPMENU_BACK1' => 'TopMenuBackgroundColor',
		'THEME_ELDY_VERMENU_BACK1' => 'LeftMenuBackgroundColor',
		'THEME_ELDY_BACKTITLE1' => 'BackgroundTableTitleColor',
		'THEME_ELDY_LINEIMPAIR1' => 'BackgroundTableLineOddColor',
		'THEME_ELDY_LINEPAIR1' => 'BackgroundTableLineEvenColor',
		'THEME_ELDY_USE_HOVER' => 'UseHoverOnLists',
	);
}

/**
 * Normalize a color into the RGB string format used by the Eldy theme.
 *
 * @param mixed $value Color as a hexadecimal string or as three comma-separated components.
 * @return string|false Normalized "r,g,b" string, an empty string to reset the value, or false if invalid.
 */
function skincoloreditorNormalizeColor($value)
{
	if (!is_string($value)) {
		return false;
	}

	$value = trim($value);
	if ($value === '') {
		return '';
	}

	// Reject invalid raw values before the core converts RGB components.
	if (strpos($value, ',') !== false) {
		$components = explode(',', $value);
		if (count($components) !== 3) {
			return false;
		}
		foreach ($components as $component) {
			if (!preg_match('/^\s*\d{1,3}\s*$/', $component) || (int) $component > 255) {
				return false;
			}
		}
	} elseif (!preg_match('/^#?(?:[0-9a-fA-F]{2}){3}$/', $value)) {
		return false;
	}

	$rgb = colorStringToArray($value, array());
	if (count($rgb) !== 3) {
		return false;
	}

	$normalized = array();
	foreach ($rgb as $component) {
		if (!is_string($component) && !is_int($component)) {
			return false;
		}

		$component = trim((string) $component);
		if (!preg_match('/^\d{1,3}$/', $component) || (int) $component > 255) {
			return false;
		}
		$normalized[] = (int) $component;
	}

	return implode(',', $normalized);
}

/**
 * Convert a stored color into the hexadecimal format expected by FormOther::selectColor().
 *
 * @param mixed $value Stored color as a hexadecimal or comma-separated RGB string.
 * @return string Hexadecimal color without "#", or an empty string if the value is empty or invalid.
 */
function skincoloreditorGetColorHex($value)
{
	$normalized = skincoloreditorNormalizeColor($value);
	if ($normalized === false || $normalized === '') {
		return '';
	}

	$rgb = colorStringToArray($normalized, array());
	return colorArrayToHex($rgb, '');
}

/**
 * Increment the theme revision so browsers reload the personalized CSS.
 *
 * @return int 1 if the revision was saved, -1 otherwise.
 */
function skincoloreditorRefreshThemeCache()
{
	global $conf, $db;

	$revision = (string) (getDolGlobalInt('MAIN_IHM_PARAMS_REV') + 1);

	return dolibarr_set_const($db, 'MAIN_IHM_PARAMS_REV', $revision, 'chaine', 0, '', $conf->entity);
}
