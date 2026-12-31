<?php
/* Copyright (C) 2012 Laurent Destailleur  <eldy@users.sourceforge.net>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * \file       htdocs/skincoloreditor/admin/quickeditor.php
 * \ingroup    skincoloreditor
 * \brief      Page to setup module SkinColorEditor
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$tmp = str_replace('\\', '/', $tmp);
$tmp2 = str_replace('\\', '/', $tmp2);
$i = strlen($tmp) - 1;  // @phan-suppress-current-line DolibarrForbiddenFunctionPlugin
$j = strlen($tmp2) - 1; // @phan-suppress-current-line DolibarrForbiddenFunctionPlugin
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formother.class.php';
require_once __DIR__.'/../lib/skincoloreditor.lib.php';

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */
'@phan-var-force Conf $conf';
'@phan-var-force DoliDB $db';
'@phan-var-force Translate $langs';
'@phan-var-force User $user';

$langs->loadLangs(array('admin', 'other', 'skincoloreditor@skincoloreditor'));

if (!isModEnabled('skincoloreditor') || !$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$error = 0;
$errormessage = '';
$colorfields = skincoloreditorGetColorFields();

/*
 * Actions
 */

if ($action === 'set') {
	$name = GETPOST('name', 'aZ09');
	$value = GETPOST('value', 'aZ09');
	if ($name !== 'THEME_ELDY_ENABLE_PERSONALIZED' || !in_array($value, array('0', '1'), true)) {
		accessforbidden();
	}

	$db->begin();
	$result = dolibarr_set_const($db, $name, $value, 'chaine', 0, '', $conf->entity);
	if ($result > 0) {
		$result = skincoloreditorRefreshThemeCache();
	}
	if ($result > 0) {
		$db->commit();
		setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	} else {
		$db->rollback();
		dol_syslog($db->lasterror(), LOG_ERR);
		setEventMessages($langs->trans('Error'), null, 'errors');
	}
}

if ($action === 'setcolor') {
	/** @var array<string, string|int> $values */
	$values = array();
	if (GETPOSTISSET('THEME_ELDY_FONT_SIZE1')) {
		$values['THEME_ELDY_FONT_SIZE1'] = GETPOSTINT('THEME_ELDY_FONT_SIZE1');
	}

	foreach ($colorfields as $name => $label) {
		if (!GETPOSTISSET($name)) {
			continue;
		}

		$normalized = skincoloreditorNormalizeColor(GETPOST($name, 'alphanohtml'));
		if ($normalized === false) {
			$error++;
			$errormessage = $langs->trans('SkinColorEditorInvalidColor', $langs->trans($label));
			break;
		}
		$values[$name] = $normalized;
	}

	if (empty($values)) {
		$error++;
	}

	if (!$error) {
		$db->begin();
		foreach ($values as $name => $value) {
			$result = dolibarr_set_const($db, $name, (string) $value, 'chaine', 0, '', $conf->entity);
			if ($result < 0) {
				$error++;
				break;
			}
		}
		if (!$error && skincoloreditorRefreshThemeCache() < 0) {
			$error++;
		}

		if ($error) {
			$db->rollback();
			dol_syslog($db->lasterror(), LOG_ERR);
		} else {
			$db->commit();
		}
	}

	if ($error) {
		setEventMessages($errormessage ? $errormessage : $langs->trans('Error'), null, 'errors');
	} else {
		setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	}
}

/*
 * View
 */

$formother = new FormOther($db);
$title = $langs->trans('SkinColorEditorSetup');
$head = skincoloreditorAdminPrepareHead();

llxHeader('', $title, '', 0, 0, '', '', '', 'mod-skincoloreditor page-admin');

$linkback = '<a href="'.dol_escape_htmltag(DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">';
$linkback .= img_picto($langs->trans('BackToModuleList'), 'fa-arrow-left', 'class="pictofixedwidth"');
$linkback .= '<span class="hideonsmartphone">'.dol_escape_htmltag($langs->trans('BackToModuleList')).'</span></a>';

print load_fiche_titre(dol_escape_htmltag($title), $linkback, 'setup');
print dol_get_fiche_head($head, 'fasteditor', dol_escape_htmltag($title), -1, 'skincoloreditor@skincoloreditor');

print dol_escape_htmltag($langs->trans('SkinColorEditorDesc')).'<br><br>';

$enabled = getDolGlobalInt('THEME_ELDY_ENABLE_PERSONALIZED');
$value = $enabled ? 0 : 1;
$url = dol_buildpath('/skincoloreditor/admin/quickeditor.php', 1).'?action=set&name=THEME_ELDY_ENABLE_PERSONALIZED&value='.$value.'&token='.newToken();
print dol_escape_htmltag($langs->trans('ActivateColorPersonalizing')).': &nbsp; ';
print '<a href="'.dol_escape_htmltag($url).'">';
print img_picto($langs->trans($enabled ? 'Enabled' : 'Disabled'), $enabled ? 'switch_on' : 'switch_off');
print '</a><br><br>';

if ($conf->theme !== 'eldy') {
	print '<div class="warning">'.img_warning().' '.dol_escape_htmltag($langs->trans('WarningSkinMustBeEldy', $conf->theme)).'</div><br>';
} elseif ($enabled && getDolUserInt('THEME_ELDY_ENABLE_PERSONALIZED')) {
	$userurl = dol_buildpath('/skincoloreditor/usercolors.php', 1).'?id='.$user->id;
	$warningtext = $langs->trans('YourUseHasPersonalized', $userurl, $langs->transnoentitiesnoconv('ColorEditor'));
	// dolPrintHTML() does not exist before Dolibarr 19
	print '<div class="warning">'.img_warning().' '.(function_exists('dolPrintHTML') ? dolPrintHTML($warningtext) : $warningtext).'</div><br>';
}

if ($enabled) {
	print '<form name="formcolor" method="POST" action="'.dol_escape_htmltag(dol_buildpath('/skincoloreditor/admin/quickeditor.php', 1)).'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="setcolor">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.dol_escape_htmltag($langs->trans('Parameter')).'</td><td>'.dol_escape_htmltag($langs->trans('Value')).'</td></tr>';

	$fontvalue = getDolGlobalString('THEME_ELDY_FONT_SIZE1');
	print '<tr class="oddeven"><td><label for="THEME_ELDY_FONT_SIZE1">'.dol_escape_htmltag($langs->trans('FontSize')).'</label></td>';
	print '<td><input type="text" class="flat" id="THEME_ELDY_FONT_SIZE1" name="THEME_ELDY_FONT_SIZE1" size="4" value="'.dol_escape_htmltag($fontvalue).'"></td></tr>';

	foreach ($colorfields as $name => $label) {
		$colorvalue = getDolGlobalString($name);
		print '<tr class="oddeven"><td><label for="'.dol_escape_htmltag('colorpicker'.$name).'">'.dol_escape_htmltag($langs->trans($label)).'</label></td>';
		print '<td>'.$formother->selectColor(skincoloreditorGetColorHex($colorvalue), $name, '', 1).'</td></tr>';
	}

	print '</table>';
	print '<div class="center marginTop"> <input type="submit" class="button" name="save" value="'.dol_escape_htmltag($langs->trans('Save')).'"></div>';
	print '</form>';
}

print dol_get_fiche_end();

llxFooter();
$db->close();
