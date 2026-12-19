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
 *	    \file       htdocs/numberwords/admin/about.php
 *      \ingroup    numberwords
 *      \brief      Page about
 */

// Load Dolibarr environment
$res=0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (! $res && ! empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res=@include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp=empty($_SERVER['SCRIPT_FILENAME'])?'':$_SERVER['SCRIPT_FILENAME'];$tmp2=realpath(__FILE__); $i=strlen($tmp)-1; $j=strlen($tmp2)-1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i]==$tmp2[$j]) { $i--; $j--; }
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i+1))."/main.inc.php")) $res=@include substr($tmp, 0, ($i+1))."/main.inc.php";
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i+1)))."/main.inc.php")) $res=@include dirname(substr($tmp, 0, ($i+1)))."/main.inc.php";
// Try main.inc.php using relative path
if (! $res && file_exists("../../main.inc.php")) $res=@include "../../main.inc.php";
if (! $res && file_exists("../../../main.inc.php")) $res=@include "../../../main.inc.php";
if (! $res) die("Include of main fails");
/**
 * @var Translate $langs
 */

require_once DOL_DOCUMENT_ROOT."/core/lib/admin.lib.php";


if (!$user->admin) {
	accessforbidden();
}

$langs->loadLangs(array("admin", "other", "numberwords@numberwords"));


/**
 * View
 */

$help_url='';
llxHeader('', '', $help_url);

$linkback='<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.img_picto($langs->trans("BackToModuleList"), 'fa-arrow-left', 'class="pictofixedwidth"').'<span class="hideonsmartphone">'.$langs->trans("BackToModuleList").'</span></a>';
print_fiche_titre($langs->trans("NumberWordsSetup"), $linkback, 'setup');

print '<span class="opacitymedium">'.$langs->trans("DescNumberWords").'</span><br>';
print '<br>';

$h=0;
$head[$h][0] = 'numberwords.php';
$head[$h][1] = $langs->trans("Setup");
$head[$h][2] = 'tabsetup';
$h++;

$head[$h][0] = $_SERVER["PHP_SELF"];
$head[$h][1] = $langs->trans("About");
$head[$h][2] = 'tababout';
$h++;

dol_fiche_head($head, 'tababout', '', -1);

dol_include_once('/numberwords/core/modules/modNumberWords.class.php');
$tmpmodule = new modNumberWords($db);
if (method_exists($tmpmodule, 'getDescLong')) {
	print $tmpmodule->getDescLong();
}

print '<br><hr><br>';

print $langs->trans("AboutInfo").'<br><br>';

print $langs->trans("MoreModules").'<br>';
$url='https://www.dolistore.com/search.php?search_query=dolicloud';
print '<br>';
print '<a href="'.$url.'" target="_blank"><img border="0" width="180" alt="'.dol_escape_htmltag(dol_string_nohtmltag($langs->transnoentities("MoreModulesLink"))).'" src="'.DOL_URL_ROOT.'/theme/dolistore_logo.png"></a><br><br><br>';

print '<br>';
print $langs->trans("MoreCloudHosting").'<br>';
$url='https://www.dolicloud.com?origin=dolimods';
print '<br>';
print '<a href="'.$url.'" target="_blank"><img border="0" width="180" alt="'.dol_escape_htmltag(dol_string_nohtmltag($langs->transnoentities("MoreCloudHostingLink"))).'" src="../img/dolicloud_logo.png"></a><br><br><br>';

print '<br>';
print $langs->trans("CompatibleWithDoliDroid").'<br>';
$url='https://play.google.com/store/apps/details?id=com.nltechno.dolidroidpro';
print '<br>';
print '<a href="'.$url.'" target="_blank"><img border="0" width="120" src="../img/dolidroid_512x512_en.png"></a><br><br>';

print '<br>';

dol_fiche_end();


llxFooter();

$db->close();
