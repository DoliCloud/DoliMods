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
 * \file       htdocs/skincoloreditor/usercolors.php
 * \ingroup    skincoloreditor
 * \brief      Page to setup SkinColorEditor for a user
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
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/usergroups.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formother.class.php';
require_once __DIR__.'/lib/skincoloreditor.lib.php';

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

$langs->loadLangs(array('users', 'admin', 'other', 'skincoloreditor@skincoloreditor'));

if (!isModEnabled('skincoloreditor')) {
	accessforbidden();
}

$id = GETPOSTINT('id');
$action = GETPOST('action', 'aZ09');
$error = 0;
$errormessage = '';
$colorfields = skincoloreditorGetColorFields();

if ($id <= 0) {
	accessforbidden();
}

$socid = ((int) $user->socid > 0 ? (int) $user->socid : 0);
$canreaduser = ($user->admin || $user->hasRight('user', 'user', 'read'));
$caneditfield = ($user->admin
	|| (($user->id == $id) && $user->hasRight('user', 'self', 'write'))
	|| (($user->id != $id) && $user->hasRight('user', 'user', 'write')));
$feature2 = (($socid && $user->hasRight('user', 'self', 'write')) ? '' : 'user');

// Read access is checked here and write access is checked again in the Actions section.
restrictedArea($user, 'user', $id, 'user&user', $feature2);
if ($user->id != $id && !$canreaduser) {
	accessforbidden();
}

$object = new User($db);
$result = $object->fetch($id, '', '', 1);
if ($result <= 0) {
	accessforbidden();
}
$object->getrights();

/*
 * Actions
 */

if (($action === 'set' || $action === 'setcolor') && !$caneditfield) {
	accessforbidden();
}

if ($action === 'set') {
	$name = GETPOST('name', 'aZ09');
	$value = GETPOST('value', 'aZ09');
	if ($name !== 'THEME_ELDY_ENABLE_PERSONALIZED' || !in_array($value, array('0', '1'), true)) {
		accessforbidden();
	}

	$params = array($name => $value);
	$db->begin();
	$result = dol_set_user_param($db, $conf, $object, $params);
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
	/** @var array<string, string|int> $params */
	$params = array();
	if (GETPOSTISSET('THEME_ELDY_FONT_SIZE1')) {
		$params['THEME_ELDY_FONT_SIZE1'] = GETPOSTINT('THEME_ELDY_FONT_SIZE1');
	}

	// Keep accepting the legacy second tab color when it is posted by an old form.
	$usercolorfields = $colorfields;
	$usercolorfields['THEME_ELDY_BACKTABCARD2'] = 'SelectTabColor2';
	foreach ($usercolorfields as $name => $label) {
		if (!GETPOSTISSET($name)) {
			continue;
		}

		$normalized = skincoloreditorNormalizeColor(GETPOST($name, 'alphanohtml'));
		if ($normalized === false) {
			$error++;
			$errormessage = $langs->trans('SkinColorEditorInvalidColor', $langs->trans($label));
			break;
		}
		$params[$name] = $normalized;
	}

	if (empty($params)) {
		$error++;
	}

	if (!$error) {
		$db->begin();
		$result = dol_set_user_param($db, $conf, $object, $params);
		if ($result < 0) {
			$error++;
		} elseif (skincoloreditorRefreshThemeCache() < 0) {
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
$title = $langs->trans('ColorEditor');

llxHeader('', $title, '', 0, 0, '', '', '', 'mod-skincoloreditor page-user');

$head = user_prepare_head($object);
print dol_get_fiche_head($head, 'tabskincoloreditors', dol_escape_htmltag($langs->trans('User')), -1, 'user');
dol_banner_tab($object, 'id', '', $canreaduser);
print '<div class="underbanner clearboth"></div>';
print dol_get_fiche_end();

print dol_escape_htmltag($langs->trans('SkinColorEditorDescUser')).'<br><br>';

$enabled = getDolUserInt('THEME_ELDY_ENABLE_PERSONALIZED', 0, $object);
$value = $enabled ? 0 : 1;
$url = dol_buildpath('/skincoloreditor/usercolors.php', 1).'?action=set&name=THEME_ELDY_ENABLE_PERSONALIZED&value='.$value.'&id='.$object->id.'&token='.newToken();
print dol_escape_htmltag($langs->trans('ActivateColorPersonalizingUser')).': &nbsp; ';
if (!$caneditfield) {
	print img_picto($langs->trans($enabled ? 'Enabled' : 'Disabled'), $enabled ? 'switch_on' : 'switch_off');
} elseif (!$enabled && !empty($dolibarr_main_demo)) {
	print '<a href="#">'.img_picto($langs->trans('DisabledInDemoMode'), 'switch_off').'</a>';
} else {
	print '<a href="'.dol_escape_htmltag($url).'">';
	print img_picto($langs->trans($enabled ? 'Enabled' : 'Disabled'), $enabled ? 'switch_on' : 'switch_off');
	print '</a>';
}
print '<br><br>';

if ($conf->theme !== 'eldy') {
	print '<div class="warning">'.img_warning().' '.dol_escape_htmltag($langs->trans('WarningSkinMustBeEldy', $conf->theme)).'</div><br>';
}

if ($enabled) {
	print dol_escape_htmltag($langs->trans('ForceSpecificValue')).':<br><br>';

	if ($caneditfield) {
		print '<form name="formcolor" method="POST" action="'.dol_escape_htmltag(dol_buildpath('/skincoloreditor/usercolors.php', 1)).'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="setcolor">';
		print '<input type="hidden" name="id" value="'.((int) $object->id).'">';
	}

	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.dol_escape_htmltag($langs->trans('Parameter')).'</td><td>'.dol_escape_htmltag($langs->trans('Value')).'</td></tr>';

	$fontvalue = getDolUserString('THEME_ELDY_FONT_SIZE1', getDolGlobalString('THEME_ELDY_FONT_SIZE1'), $object);
	print '<tr class="oddeven"><td><label for="THEME_ELDY_FONT_SIZE1">'.dol_escape_htmltag($langs->trans('FontSize')).'</label></td><td>';
	if ($caneditfield) {
		print '<input type="text" class="flat" id="THEME_ELDY_FONT_SIZE1" name="THEME_ELDY_FONT_SIZE1" size="4" value="'.dol_escape_htmltag($fontvalue).'">';
	} else {
		print dol_escape_htmltag($fontvalue);
	}
	print '</td></tr>';

	foreach ($colorfields as $name => $label) {
		$colorvalue = getDolUserString($name, getDolGlobalString($name), $object);
		print '<tr class="oddeven"><td><label for="'.dol_escape_htmltag('colorpicker'.$name).'">'.dol_escape_htmltag($langs->trans($label)).'</label></td><td>';
		if ($caneditfield) {
			print $formother->selectColor(skincoloreditorGetColorHex($colorvalue), $name, '', 1);
		} else {
			print FormOther::showColor($colorvalue, $langs->trans('Default'));
		}
		print '</td></tr>';
	}

	print '</table>';
	if ($caneditfield) {
		print '<div class="center marginTop"> <input type="submit" class="button" name="save" value="'.dol_escape_htmltag($langs->trans('Save')).'"></div>';
		print '</form>';
	}
}

llxFooter();
$db->close();
