<?php
/* Copyright (C) 2011 Jonathan
 * Copyright (C) 2011 Laurent Destailleur  <eldy@users.sourceforge.net>
 *
 * Licensed under the GNU GPL v3 or higher (See file gpl-3.0.html)
 */

/**
 *       \file       htdocs/openstreetmap/maps.php
 *       \ingroup    openstreetmap
 *       \brief      Main openstreetmap area page
 *       \author     Laurent Destailleur
 */

if (!defined('MAIN_SECURITY_FORCERP')) {
	// https://wiki.openstreetmap.org/wiki/Referer
	define('MAIN_SECURITY_FORCERP', 'strict-origin-when-cross-origin');
}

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
if (! $res && file_exists("../main.inc.php")) $res=@include "../main.inc.php";
if (! $res && file_exists("../../main.inc.php")) $res=@include "../../main.inc.php";
if (! $res && file_exists("../../../main.inc.php")) $res=@include "../../../main.inc.php";
if (! $res) die("Include of main fails");
/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */
require_once DOL_DOCUMENT_ROOT."/core/lib/company.lib.php";
require_once DOL_DOCUMENT_ROOT."/core/lib/contact.lib.php";
require_once DOL_DOCUMENT_ROOT."/core/lib/member.lib.php";
require_once DOL_DOCUMENT_ROOT."/contact/class/contact.class.php";
dol_include_once("/openstreetmap/lib/openstreetmap.lib.php");

$langs->load("openstreetmap@openstreetmap");

// url is:  maps.php?mode=thirdparty|contact|member|user&id=id

if (!isModEnabled('openstreetmap')) {
	accessforbidden();
}

$mode=GETPOST('mode', 'aZ09');
$address='';
$object=null;
$dol_openinpopup=GETPOST('dol_openinpopup', 'aZ09');	// Name of popup if page is opened into a dialog popup, empty if opened in a standard page

// Load third party
if (empty($mode) || $mode=='societe' || $mode=='thirdparty') {
	include_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
	$id = GETPOSTINT('id');
	$object = new Societe($db);
	$object->id = $id;
	$object->fetch($id);
	restrictedArea($user, 'societe', $object->id, '&societe', '', 'fk_soc', 'rowid', 0);
	$address = $object->getFullAddress(1, ', ');
}
if ($mode=='contact') {
	include_once DOL_DOCUMENT_ROOT.'/contact/class/contact.class.php';
	$id = GETPOSTINT('id');
	$object = new Contact($db);
	$object->id = $id;
	$object->fetch($id);
	restrictedArea($user, 'contact', $id, 'socpeople&societe', '', '', 'rowid', 0);
	$address = $object->getFullAddress(1, ', ');
}
if ($mode=='member') {
	include_once DOL_DOCUMENT_ROOT.'/adherents/class/adherent.class.php';
	$id = GETPOSTINT('id');
	$object = new Adherent($db);
	$object->id = $id;
	$object->fetch($id);
	restrictedArea($user, 'adherent', $object->id, '', '', 'socid', 'rowid', 0);
	$address = $object->getFullAddress(1, ', ');
}
if ($mode=='user') {
	include_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';
	$id = GETPOSTINT('id');
	$object = new User($db);
	$object->id = $id;
	$object->fetch($id);
	$address = $object->getFullAddress(1, ', ');
}
if (!is_object($object) || $object->id <= 0) {
	accessforbidden('Bad value for mode or id');
}

// Security check for users (third parties, contacts and members are checked when loaded)
if ($mode == 'user') {
	if ($object->id != $user->id && !$user->hasRight('user', 'user', 'lire') && !$user->admin) {
		accessforbidden();
	}
}

if (isset($object->logo) && !is_null($object->logo)) {
	$showlogo = true;
} else {
	$showlogo = false;
}
if (isset($object->barcode_type) && !is_null($object->barcode_type)) {
	$showbarcode = true;
} else {
	$showbarcode = false;
}

/*
 * View
 */

llxHeader();

$form=new Form($db);

// Tabs of the card
$head=array();
$title='';
$picto='';
if (empty($mode) || $mode=='societe' || $mode=='thirdparty') {
	$head = societe_prepare_head($object);
	$title=$langs->trans("ThirdParty");
	$picto='company';
}
if ($mode=='contact') {
	$head = contact_prepare_head($object);
	$title=$langs->trans("ContactsAddresses");
	$picto='contact';
}
if ($mode=='member') {
	$head = member_prepare_head($object);
	$title=$langs->trans("Member");
	$picto='user';
}
if ($mode=='user') {
	require_once DOL_DOCUMENT_ROOT.'/core/lib/usergroups.lib.php';
	$head = user_prepare_head($object);
	$title=$langs->trans("User");
	$picto='user';
}

// Hide the header with tabs and banner when the page is opened into a dialog popup
if (empty($dol_openinpopup)) {
	print dol_get_fiche_head($head, 'gmaps', $title, -1, $picto);


	print '<table class="border" width="100%">';

	// Name
	print '<tr><td width="20%">'.$langs->trans('ThirdPartyName').'</td>';
	print '<td colspan="3">';
	print $form->showrefnav($object, 'id', '', (empty($user->socid) ? 1 : 0), 'rowid', 'nom', '', '&mode='.$mode);
	print '</td>';
	print '</tr>';


	// Status
	print '<tr><td>'.$langs->trans("Status").'</td>';
	print '<td colspan="'.(2+(($showlogo || $showbarcode)?0:1)).'">';
	print $object->getLibStatut(2);
	print '</td>';
	print '</tr>';

	// Address
	print "<tr><td valign=\"top\">".$langs->trans('Address').'</td><td colspan="'.(2+(($showlogo || $showbarcode)?0:1)).'">';
	dol_print_address((string) $object->address, 'gmap', $mode, $object->id);
	print "</td></tr>";

	// Zip / Town
	print '<tr><td width="25%">'.$langs->trans('Zip').' / '.$langs->trans("Town").'</td><td colspan="'.(2+(($showlogo || $showbarcode)?0:1)).'">';
	print dol_escape_htmltag($object->zip).($object->zip && $object->town?" / ":"").dol_escape_htmltag($object->town);
	print "</td>";
	print '</tr>';

	// Country
	print '<tr><td>'.$langs->trans("Country").'</td><td colspan="'.(2+(($showlogo || $showbarcode)?0:1)).'" nowrap="nowrap">';
	$img=picto_from_langcode($object->country_code);
	print ($img?$img.' ':'').dol_escape_htmltag($object->country);
	print '</td></tr>';

	// State
	if (!getDolGlobalString('SOCIETE_DISABLE_STATE')) print '<tr><td>'.$langs->trans('State').'</td><td colspan="'.(2+(($showlogo || $showbarcode)?0:1)).'">'.dol_escape_htmltag($object->state).'</td>';

	print '</table>';
}


// Show maps

if ($address && $address != $object->country) {
	$obj = new stdClass();
	$obj->address = $object->address;
	$obj->zip = $object->zip;
	$obj->town = $object->town;
	$obj->country_code = $object->country_code;
	$obj->country = $object->country;
	$obj->state = isset($object->state) ? $object->state : '';

	$typeobject = (empty($mode) || $mode == 'societe') ? 'thirdparty' : $mode;
	$point = openstreetmap_get_coordinates($db, $typeobject, $object->id, $obj);

	print '<br><div class="center">';
	if (isset($point['lat'])) {
		$zoom = getDolGlobalInt('OPENSTREETMAP_MAPS_ZOOM_LEVEL', 15);

		// Color of the marker: natures of the third party (also for a contact), kind of member
		$natureobj = new stdClass();
		if ($typeobject == 'thirdparty') {
			$natureobj->client = $object->client;
			$natureobj->fournisseur = $object->fournisseur;
		} elseif ($typeobject == 'contact') {
			if ($object->socid > 0 && $object->fetch_thirdparty() > 0 && is_object($object->thirdparty)) {
				$natureobj->soc_client = $object->thirdparty->client;
				$natureobj->soc_fournisseur = $object->thirdparty->fournisseur;
			}
		} elseif ($typeobject == 'member') {
			$natureobj->morphy = $object->morphy;
		}
		$natures = openstreetmap_marker_natures($typeobject, $natureobj);

		$objectname = (isset($object->name) && $object->name ? $object->name : $object->getFullName($langs));
		$popup = '<b>'.dol_escape_htmltag($objectname).'</b><br>'.dol_escape_htmltag($address);

		print openstreetmap_include_leaflet(0);
		print '<div id="map" class="divmap" style="width: '.($dol_openinpopup ? '100%' : '90%').'; height: 500px; margin: 0 auto;"></div>';
		print '<script>
		(function() {
			var map = L.map("map").setView(['.((float) $point['lat']).', '.((float) $point['lon']).'], '.((int) $zoom).');
			L.tileLayer("'.dol_escape_js(openstreetmap_get_tile_url(), 2).'", {
				maxZoom: 19,
				attribution: "'.dol_escape_js(openstreetmap_get_tile_attribution(), 2).'"
			}).addTo(map);
			L.control.scale().addTo(map);
			OsmMarkers.marker('.((float) $point['lat']).', '.((float) $point['lon']).', '.openstreetmap_json_for_script($natures).', \''.dol_escape_js($popup, 1).'\').addTo(map);
		})();
		</script>';
	} else {
		print $langs->trans('OpenStreetMapMapsAddressNotFound');
		if (!empty($point['label'])) {
			print ' <span class="opacitymedium">('.dol_escape_htmltag($point['label']).')</span>';
		}
	}
	print '</div>';
} else {
	print '<br>'.$langs->trans("OpenStreetMapAddressNotDefined").'<br>';
}

print dol_get_fiche_end();

llxFooter();

$db->close();
