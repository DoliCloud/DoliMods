<?php
/* Copyright (C) 2008-2011 Laurent Destailleur  <eldy@users.sourceforge.net>
 *
 * Licensed under the GNU GPL v3 or higher (See file gpl-3.0.html)
 */

/**     \defgroup   openstreetmap     Module OpenStreetMap
 *      \brief      Module to OpenStreetMap tools integration.
 */

/**
 *      \file       htdocs/openstreetmap/core/modules/modOpenStreetMap.class.php
 *      \ingroup    openstreetmap
 *      \brief      Description and activation file for module OpenStreetMap
 */
include_once DOL_DOCUMENT_ROOT ."/core/modules/DolibarrModules.class.php";


/**
 *	Description and activation class for module OpenStreetMap
 */
class modOpenStreetMap extends DolibarrModules
{
	/**
	 *   Constructor. Define names, constants, directories, boxes, permissions
	 *
	 *   @param		DoliDB		$db		Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;

		// Id for module (must be unique).
		// Use here a free id (See in Home -> System information -> Dolibarr for list of used module id).
		$this->numero = 101160;
		// Key text used to identify module (for permission, menus, etc...)
		$this->rights_class = 'openstreetmap';

		// Family can be 'crm','financial','hr','projects','product','technic','other'
		// It is used to group modules in module setup page
		$this->family = "interface";
		// Module label (no space allowed), used if translation string 'ModuleXXXName' not found (where XXX is value of numeric property 'numero' of module)
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		// Module description used if translation string 'ModuleXXXDesc' not found (XXX is value MyModule)
		$this->description = "Module to integrate OpenStreetMap tools in dolibarr (maps, geocoding with PDOK for the Netherlands and Nominatim, Dutch address autofill)";
		$this->editor_name = 'DoliCloud';
		$this->editor_url = 'https://www.dolicloud.com?origin=dolimods';
		// Possible values for version are: 'development', 'experimental', 'dolibarr' or version
		$this->version = '3.4';
		// Key used in llx_const table to save module status enabled/disabled (where MYMODULE is value of property name of module in uppercase)
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		// Name of image file used for this module.
		// If file is in theme/yourtheme/img directory under name object_pictovalue.png, use this->picto='pictovalue'
		// If file is in module/img directory under name object_pictovalue.png, use this->picto='pictovalue@module'
		$this->picto='openstreetmap@openstreetmap';

		// Defined if the directory /mymodule/inc/triggers/ contains triggers or not
		$this->module_parts = array(
			'triggers' => 0,
			// Hook context 'main' is used to allow the map tiles into the Content Security Policy (see class/actions_openstreetmap.class.php)
			// Contexts 'thirdpartylist', 'contactlist', 'poslist' and the contact list variants 'contactprospectlist', 'contactcustomerlist',
			// 'contactsupplierlist', 'contactotherlist' add the geocoding columns (latitude, longitude, geocoded status) on the lists of third parties and contacts
			'hooks' => array('main', 'thirdpartylist', 'contactlist', 'poslist', 'contactprospectlist', 'contactcustomerlist', 'contactsupplierlist', 'contactotherlist'),
			// Address autofill on third party, contact and member forms (OPENSTREETMAP_PDOK_AUTOFILL and OPENSTREETMAP_EU_AUTOFILL)
			'js' => array('/openstreetmap/js/pdokautofill.js'),
		);

		// Data directories to create when module is enabled
		$this->dirs = array();

		// Config pages. Put here list of php page names stored in admin directory used to setup module
		$this->config_page_url = array('openstreetmap_maps.php@openstreetmap');

		// Dependencies
		$this->depends = array();		// List of modules id that must be enabled if this module is enabled
		$this->requiredby = array();	// List of modules id to disable if this one is disabled
		$this->phpmin = array(5,6);					// Minimum version of PHP required by module
		$this->need_dolibarr_version = array(18, 0, -4);	// Minimum version of Dolibarr required by module
		$this->langfiles = array("openstreetmap@openstreetmap");

		// Constants
		$this->const = array(
			0 => array('OPENSTREETMAP_PDOK_AUTOFILL', 'chaine', '1', 'Fill street and town of Dutch addresses from postcode and house number (PDOK)', 0, 'current', 0),
			1 => array('OPENSTREETMAP_EU_AUTOFILL', 'chaine', '1', 'Address suggestions for all countries (Photon on OpenStreetMap data) and town from postcode', 0, 'current', 0),
		);
		// Name of the Transifex project where the translations of this module are hosted
		$this->const[] = array('OPENSTREETMAP_TRANSIFEX_PROJECT', 'chaine', 'dolicloud/dolimods', 'The Transifex project (organisation/project) where translations of this module are hosted', 0, 'allentities', 1);

		// Tabs
		$this->tabs = array();

		// Boxes
		$this->boxes = array();			// List of boxes

		// Scheduled job: import of the zip codes and towns waiting in the queue (tab "Zip codes and towns" of the setup).
		// Disabled by default: it is enabled when a file is put in the queue and disabled again when the queue is empty.
		// Without the module Scheduled jobs, the import runs while the setup page is open.
		$this->cronjobs = array(
			0 => array(
				'label' => 'OpenStreetMapZiptownImportJob',
				'jobtype' => 'method',
				'class' => '/openstreetmap/class/ziptownjob.class.php',
				'objectname' => 'OpenStreetMapZiptownJob',
				'method' => 'runQueue',
				'parameters' => '',
				'comment' => 'OpenStreetMapZiptownImportJobDesc',
				'frequency' => 5,
				'unitfrequency' => 60,
				'priority' => 50,
				'status' => 0,
				'test' => 'isModEnabled("openstreetmap")',
			),
		);

		// Permissions
		$this->rights = array();		// Permission array used by this module

		// Main menu entries
		$this->menu = array();			// List of menus to add
		$r=0;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=companies,fk_leftmenu=thirdparties',
			'type' => 'left',
			'titre' => 'OpenStreetMapMenuMap',
			'mainmenu' => 'companies',
			'leftmenu' => 'openstreetmap_thirdparties',
			'url' => '/openstreetmap/maps_all.php?mode=thirdparty&leftmenu=thirdparties',
			'langs' => 'openstreetmap@openstreetmap',
			'position' => 1000,
			'enabled' => 'isModEnabled("openstreetmap") && isModEnabled("societe") && getDolGlobalString("OPENSTREETMAP_ENABLE_MAPS")',
			'perms' => '$user->hasRight("societe", "lire")',
			'target' => '',
			'user' => 0
		);
		$r++;
		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=companies,fk_leftmenu=contacts',
			'type' => 'left',
			'titre' => 'OpenStreetMapMenuMap',
			'mainmenu' => 'companies',
			'leftmenu' => 'openstreetmap_contacts',
			'url' => '/openstreetmap/maps_all.php?mode=contact&leftmenu=contacts',
			'langs' => 'openstreetmap@openstreetmap',
			'position' => 1000,
			// Contacts usually share the address of their third party: entry shown only when asked in setup
			'enabled' => 'isModEnabled("openstreetmap") && isModEnabled("societe") && getDolGlobalString("OPENSTREETMAP_ENABLE_MAPS_CONTACTS") && getDolGlobalString("OPENSTREETMAP_MENU_MAP_CONTACTS")',
			'perms' => '$user->hasRight("societe", "contact", "lire")',
			'target' => '',
			'user' => 0
		);
		$r++;
		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=members',
			'type' => 'left',
			'titre' => 'OpenStreetMapMenuMap',
			'mainmenu' => 'members',
			'leftmenu' => 'openstreetmap_members',
			'url' => '/openstreetmap/maps_all.php?mode=member&leftmenu=members',
			'langs' => 'openstreetmap@openstreetmap',
			'position' => 1000,
			'enabled' => 'isModEnabled("openstreetmap") && isModEnabled("adherent") && getDolGlobalString("OPENSTREETMAP_ENABLE_MAPS_MEMBERS")',
			'perms' => '$user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0
		);
		$r++;
	}

	/**
	 *		Function called when module is enabled.
	 *		The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 *		It also creates data directories
	 *
	 *      @param      string	$options    Options when enabling module ('', 'noboxes')
	 *      @return     int             	1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		$result = $this->_load_tables('/openstreetmap/sql/');
		if ($result < 0) {
			return -1;
		}

		$sql = array();

		return $this->_init($sql, $options);
	}


	/**
	 *		Function called when module is disabled.
	 *      Remove from database constants, boxes and permissions from Dolibarr database.
	 *		Data directories are not deleted
	 *
	 *      @param      string	$options    Options when enabling module ('', 'noboxes')
	 *      @return     int             	1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();

		return $this->_remove($sql, $options);
	}
}
