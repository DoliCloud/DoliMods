<?php
/* Copyright (C) 2013 Laurent Destailleur  <eldy@users.sourceforge.net>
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
 * or see http://www.gnu.org/
 */

/**
 * \file       htdocs/skincoloreditor/admin/about.php
 * \ingroup    skincoloreditor
 * \brief      About page of module SkinColorEditor.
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
require_once __DIR__.'/../lib/skincoloreditor.lib.php';

/**
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */
'@phan-var-force DoliDB $db';
'@phan-var-force Translate $langs';
'@phan-var-force User $user';

$langs->loadLangs(array('admin', 'other', 'skincoloreditor@skincoloreditor'));

if (!isModEnabled('skincoloreditor') || !$user->admin) {
	accessforbidden();
}

/*
 * Actions
 */

// None

/*
 * View
 */

$title = $langs->trans('SkinColorEditorSetup');
$head = skincoloreditorAdminPrepareHead();

llxHeader('', $title, '', 0, 0, '', '', '', 'mod-skincoloreditor page-admin_about');

$linkback = '<a href="'.dol_escape_htmltag(DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">';
$linkback .= img_picto($langs->trans('BackToModuleList'), 'fa-arrow-left', 'class="pictofixedwidth"');
$linkback .= '<span class="hideonsmartphone">'.dol_escape_htmltag($langs->trans('BackToModuleList')).'</span></a>';

print load_fiche_titre(dol_escape_htmltag($title), $linkback, 'setup');
print dol_get_fiche_head($head, 'about', dol_escape_htmltag($title), -1, 'skincoloreditor@skincoloreditor');

dol_include_once('/skincoloreditor/core/modules/modSkinColorEditor.class.php');
$tmpmodule = new modSkinColorEditor($db);
// dolPrintHTML() does not exist before Dolibarr 19
$desclong = $tmpmodule->getDescLong();
print (function_exists('dolPrintHTML') ? dolPrintHTML($desclong) : $desclong);

print '<br><hr><br>';
$aboutinfo = $langs->trans('AboutInfo');
print (function_exists('dolPrintHTML') ? dolPrintHTML($aboutinfo) : $aboutinfo).'<br><br>';

print dol_escape_htmltag($langs->trans('MoreModules')).'<br>';
$url = 'https://www.dolistore.com/search.php?search_query=dolicloud';
$alt = dol_string_nohtmltag($langs->transnoentities('MoreModulesLink'));
print '<a href="'.dol_escape_htmltag($url).'" target="_blank" rel="noopener noreferrer external">';
print '<img width="180" alt="'.dol_escape_htmltag($alt).'" src="'.dol_escape_htmltag(DOL_URL_ROOT.'/theme/dolistore_logo.png').'"></a><br><br>';

print dol_escape_htmltag($langs->trans('MoreCloudHosting')).'<br>';
$url = 'https://www.dolicloud.com?origin=dolimods';
$alt = dol_string_nohtmltag($langs->transnoentities('MoreCloudHostingLink'));
$imageurl = dol_buildpath('/skincoloreditor/img/dolicloud_logo.png', 1);
print '<a href="'.dol_escape_htmltag($url).'" target="_blank" rel="noopener noreferrer external">';
print '<img width="180" alt="'.dol_escape_htmltag($alt).'" src="'.dol_escape_htmltag($imageurl).'"></a><br><br>';

print dol_escape_htmltag($langs->trans('CompatibleWithDoliDroid')).'<br>';
$url = 'https://play.google.com/store/apps/details?id=com.nltechno.dolidroidpro';
$imageurl = dol_buildpath('/skincoloreditor/img/dolidroid_512x512_en.png', 1);
print '<a href="'.dol_escape_htmltag($url).'" target="_blank" rel="noopener noreferrer external">';
print '<img width="180" alt="DoliDroid" src="'.dol_escape_htmltag($imageurl).'"></a><br>';

print dol_get_fiche_end();

llxFooter();
$db->close();
