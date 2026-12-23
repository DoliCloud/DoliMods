<?php
/* This program is free software; you can redistribute it and/or modify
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
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *	\file		htdocs/openstreetmap/class/actions_openstreetmap.class.php
 *	\ingroup	openstreetmap
 *	\brief		Hook file of the module OpenStreetMap
 */

dol_include_once('/openstreetmap/lib/openstreetmap.lib.php');


/**
 *	Class of the hooks of the module OpenStreetMap
 *
 *	Note for the list hooks (printFieldList*): they must only set $this->resprints and never read
 *	or write $hookmanager->resPrint. Before Dolibarr 25.0, HookManager::executeHooks() does not
 *	reset resPrint at the start of a call: it still holds the output of the previous call, and
 *	reading it re-appends the previous fragments (SQL syntax error seen on Dolibarr 24.0.5).
 *	HookManager accumulates the resprints of all the hooks of a call itself.
 */
class ActionsOpenstreetmap
{
	/**
	 * @var DoliDB Database handler
	 */
	public $db;

	/**
	 * @var string Error message
	 */
	public $error = '';

	/**
	 * @var string[] Error messages
	 */
	public $errors = array();

	/**
	 * @var array<string,mixed> Hook results
	 */
	public $results = array();

	/**
	 * @var string String returned by the hook
	 */
	public $resprints = '';


	/**
	 * Constructor
	 *
	 * @param	DoliDB	$db		Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Allow the tiles of the tile server of the setup (OPENSTREETMAP_TILE_URL) into the Content Security Policy
	 * of the pages of the module
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters ('contentsecuritypolicy', 'mode')
	 * @param	?CommonObject		$object			Not used
	 * @param	?string				$action			Not used
	 * @param	HookManager			$hookmanager	Hook manager (->resPrint is the policy changed by the previous hooks)
	 * @return	int									0 to keep the policy, 1 to replace it with $this->resprints
	 */
	public function setContentSecurityPolicy($parameters, &$object, &$action, $hookmanager)
	{
		$csp = empty($parameters['contentsecuritypolicy']) ? '' : (string) $parameters['contentsecuritypolicy'];
		// Complete the policy of the previous hooks of this call, if any, so their changes are kept
		if ($hookmanager->resNbOfHooks > 1 && !empty($hookmanager->resPrint)) {
			$csp = (string) $hookmanager->resPrint;
		}
		// Give the policy to the next hooks, even if not changed, so they never read a value of another call
		$hookmanager->resPrint = $csp;
		// Only the pages of the module show maps
		if ($csp === '' || strpos((string) $_SERVER['PHP_SELF'], '/openstreetmap/') === false) {
			return 0;
		}

		$source = openstreetmap_get_tile_csp_source();
		if ($source === '') {
			dol_syslog("openstreetmap: tile URL not usable for the Content Security Policy: ".openstreetmap_get_tile_url(), LOG_WARNING);
			return 0;
		}
		$newcsp = openstreetmap_csp_add_img_source($csp, $source);
		if ($newcsp === $csp) {
			return 0;
		}
		$this->resprints = $newcsp;
		// Give the result to the next hooks (older Dolibarr versions do not do it)
		$hookmanager->resPrint = $newcsp;

		return 1;
	}

	/**
	 * Return the geocoding type of the object and the SQL alias of its table when the hook is called
	 * on the list of third parties or on the list of contacts.
	 *
	 * The hook context 'main' of the module is active on every page, so the page is checked too:
	 * the geocoding columns are added only on societe/list.php and contact/list.php. The other pages
	 * that call the same list hooks with a third party or a contact object (societe/website.php,
	 * societe/consumption.php, societe/paymentmodes.php, ...) build their SQL with other aliases
	 * and must not receive the SQL parts.
	 *
	 * @param	?CommonObject		$object					Object passed to the hook (a Societe on the list of third parties, a Contact on the list of contacts)
	 * @return	array{typeobject:string,alias:string}|null	Array with keys 'typeobject' ('thirdparty' or 'contact') and 'alias' ('s' or 'p'), null if the hook is not called on a supported list page
	 */
	private static function getGeocodingListContext($object)
	{
		if (!is_object($object) || empty($object->table_element) || !in_array($object->table_element, array('societe', 'socpeople'), true)) {
			return null;
		}
		if (!preg_match('#/(societe|contact)/list\.php$#', str_replace('\\', '/', (string) $_SERVER['PHP_SELF']))) {
			return null;
		}
		if ($object->table_element === 'societe') {
			return array('typeobject' => 'thirdparty', 'alias' => 's');
		}
		return array('typeobject' => 'contact', 'alias' => 'p');
	}

	/**
	 * Return the definitions of the geocoding columns added on the lists of third parties and contacts.
	 * The columns are hidden by default ('checked' => '0'): the user selects them with the field selector of the list.
	 *
	 * @return	array<string,array{label:string,checked:string,enabled:string,position:int}>	Definitions of the columns, the key is the field key used in $arrayfields
	 */
	private static function getGeocodingListFields()
	{
		return array(
			'osm.latitude' => array('label' => 'OpenStreetMapLatitude', 'checked' => '0', 'enabled' => '1', 'position' => 90),
			'osm.longitude' => array('label' => 'OpenStreetMapLongitude', 'checked' => '0', 'enabled' => '1', 'position' => 91),
			'osm.isgeocoded' => array('label' => 'OpenStreetMapIsGeocoded', 'checked' => '0', 'enabled' => '1', 'position' => 92),
		);
	}

	/**
	 * Add the geocoding columns (latitude, longitude, geocoded status) to the fields of the lists of third parties and contacts.
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters ('arrayfields' => &$arrayfields)
	 * @param	?CommonObject		$object			Object of the page (a Societe on societe/list.php, a Contact on contact/list.php)
	 * @param	?string				$action			Not used
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									0, the fields are added into $parameters['arrayfields']
	 */
	public function completeArrayFields($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		if (self::getGeocodingListContext($object) === null || empty($parameters['arrayfields']) || !is_array($parameters['arrayfields'])) {
			return 0;
		}
		// Load the lang of the module so the field selector of the list shows the translated labels of the columns
		$langs->loadLangs(array('openstreetmap@openstreetmap'));

		$arrayfields = &$parameters['arrayfields'];
		foreach (self::getGeocodingListFields() as $key => $fielddefinition) {
			$arrayfields[$key] = $fielddefinition;
		}
		return 0;
	}

	/**
	 * Add the geocoding data (latitude, longitude, result code and label) and the computed sort key
	 * of the geocoded state to the SELECT of the lists of third parties and contacts.
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters (empty array on the list pages)
	 * @param	?CommonObject		$object			Object of the page (a Societe on societe/list.php, a Contact on contact/list.php)
	 * @param	?string				$action			Not used
	 * @param	HookManager			$hookmanager	Hook manager (unused)
	 * @return	int									1, the SQL part is returned into $this->resprints
	 */
	public function printFieldListSelect($parameters, &$object, &$action, $hookmanager)
	{
		if (self::getGeocodingListContext($object) === null) {
			return 0;
		}
		// osm_geocoded_sort is the portable sort key of the column 'osm.isgeocoded' (CASE WHEN works on
		// MySQL, MariaDB and PostgreSQL): 1 when the address is located, 0 otherwise.
		// Only set $this->resprints: HookManager accumulates the fragments of the hooks of the call itself
		// (see the note of the class docblock).
		$this->resprints = ', osmgeo.latitude as osm_latitude, osmgeo.longitude as osm_longitude, osmgeo.result_code as osm_result_code, osmgeo.result_label as osm_result_label, CASE WHEN osmgeo.latitude IS NULL THEN 0 ELSE 1 END as osm_geocoded_sort';

		return 1;
	}

	/**
	 * Add the JOIN on the table of the geocoding data to the FROM of the lists of third parties and contacts.
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters (empty array on the list pages)
	 * @param	?CommonObject		$object			Object of the page (a Societe on societe/list.php, a Contact on contact/list.php)
	 * @param	?string				$action			Not used
	 * @param	HookManager			$hookmanager	Hook manager (unused)
	 * @return	int									1, the SQL part is returned into $this->resprints
	 */
	public function printFieldListFrom($parameters, &$object, &$action, $hookmanager)
	{
		$context = self::getGeocodingListContext($object);
		if ($context === null) {
			return 0;
		}
		$alias = $context['alias'];
		$typeobject = $context['typeobject'];
		$this->resprints = ' LEFT JOIN '.$this->db->prefix()."openstreetmap_geo as osmgeo ON osmgeo.fk_object = ".$alias.".rowid AND osmgeo.type_object = '".$typeobject."' AND osmgeo.entity = ".$alias.".entity";

		return 1;
	}

	/**
	 * Add the conditions of the geocoded-state filter to the WHERE of the lists of third parties and contacts.
	 * The filter is set with the select of the column 'osm.isgeocoded' on the filter row (hook printFieldListOption).
	 *
	 * The contract of the hook differs between the two list pages: societe/list.php appends ->resPrint to $sql
	 * when the hook returns an empty value and replaces $sql otherwise, contact/list.php always appends
	 * ->resPrint. This method therefore always returns 0 and puts the conditions into $this->resprints.
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters (array('socid', 'sql') on societe/list.php, empty array on contact/list.php)
	 * @param	?CommonObject		$object			Object of the page (a Societe on societe/list.php, a Contact on contact/list.php)
	 * @param	?string				$action			Not used
	 * @param	HookManager			$hookmanager	Hook manager (unused)
	 * @return	int									0, the conditions are appended to $sql by the core through $this->resprints
	 */
	public function printFieldListWhere($parameters, &$object, &$action, $hookmanager)
	{
		if (self::getGeocodingListContext($object) === null) {
			return 0;
		}
		$state = GETPOST('search_osm_state', 'aZ09');
		if (!is_string($state)) {
			$state = '';
		}
		// Whitelist of the filter states: anything else (empty value included) means no filter.
		// The alias osmgeo exists here because printFieldListFrom ran under the same guard on the same page.
		$conditions = array(
			// The address is located: the JOIN matched a row with coordinates
			'located' => ' AND osmgeo.latitude IS NOT NULL',
			// Never geocoded: the LEFT JOIN matched no row (fk_object is NOT NULL in the table)
			'notgeocoded' => ' AND osmgeo.fk_object IS NULL',
			// Geocoding searched but not located: a row exists without coordinates (ZERO_RESULTS, NO_ADDRESS, errors)
			'failed' => ' AND osmgeo.fk_object IS NOT NULL AND osmgeo.latitude IS NULL',
		);
		if (!isset($conditions[$state])) {
			return 0;
		}
		$this->resprints = $conditions[$state];

		return 0;
	}

	/**
	 * Add the geocoded-state filter to the parameters of the list links (pagination, sort) of the lists
	 * of third parties and contacts, so the filter survives the navigation.
	 *
	 * The contract of the hook differs between the two list pages: societe/list.php passes 'param' by
	 * reference and contact/list.php passes an empty array, but both append ->resPrint to $param
	 * unconditionally. This method therefore only sets $this->resprints and never touches the parameters.
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters (array('param' => &$param) on societe/list.php, empty array on contact/list.php)
	 * @param	?CommonObject		$object			Object of the page (a Societe on societe/list.php, a Contact on contact/list.php)
	 * @param	?string				$action			Not used
	 * @param	HookManager			$hookmanager	Hook manager (unused)
	 * @return	int									1 when the filter is added to $this->resprints, 0 otherwise
	 */
	public function printFieldListSearchParam($parameters, &$object, &$action, $hookmanager)
	{
		if (self::getGeocodingListContext($object) === null) {
			return 0;
		}
		$state = GETPOST('search_osm_state', 'aZ09');
		if (!is_string($state)) {
			$state = '';
		}
		// Only the active filter states are propagated: the empty value and anything else mean no filter
		if (!in_array($state, array('located', 'notgeocoded', 'failed'), true)) {
			return 0;
		}
		$this->resprints = '&search_osm_state='.urlencode($state);

		return 1;
	}

	/**
	 * Add the filter cells of the geocoding columns on the filter row of the lists of third parties and contacts.
	 * The column 'osm.isgeocoded' gets a select to filter on the geocoded state, the other columns stay empty.
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters ('arrayfields' => $arrayfields)
	 * @param	?CommonObject		$object			Object of the page (a Societe on societe/list.php, a Contact on contact/list.php)
	 * @param	?string				$action			Not used
	 * @param	HookManager			$hookmanager	Hook manager (unused)
	 * @return	int									1 if cells were added, 0 otherwise
	 */
	public function printFieldListOption($parameters, &$object, &$action, $hookmanager)
	{
		global $form, $langs;

		if (self::getGeocodingListContext($object) === null) {
			return 0;
		}
		$langs->loadLangs(array('openstreetmap@openstreetmap'));

		$search_osm_state = GETPOST('search_osm_state', 'aZ09');
		if (!is_string($search_osm_state)) {
			$search_osm_state = '';
		}
		$html = '';
		foreach (self::getGeocodingListFields() as $key => $fielddefinition) {
			if (empty($parameters['arrayfields'][$key]['checked'])) {
				continue;
			}
			if ($key === 'osm.isgeocoded') {
				// Select of the geocoded state, read back by printFieldListWhere and printFieldListSearchParam.
				// The first option has an empty value: no filter. 'All' is a key of the core lang main.
				$html .= '<td class="liste_titre center">';
				$html .= $form->selectarray('search_osm_state', array(
					'' => $langs->trans('All'),
					'located' => $langs->trans('OpenStreetMapLocated'),
					'notgeocoded' => $langs->trans('OpenStreetMapNotGeocoded'),
					'failed' => $langs->trans('OpenStreetMapGeocodedError'),
				), $search_osm_state, 0, 0, 0, '', 0, 0, 0, '', 'maxwidth100', 1);
				$html .= '</td>';
			} else {
				// Empty filter cell to keep the filter row aligned with the other columns
				$html .= '<td class="liste_titre center"></td>';
			}
		}
		if ($html === '') {
			return 0;
		}
		$this->resprints = $html;

		return 1;
	}

	/**
	 * Add the sortable header cells of the geocoding columns on the title row of the lists of third parties and contacts.
	 *
	 * @param	array{arrayfields: array<string,array{label: string, checked?: string|int}>, param: string, sortfield: string, sortorder: string, totalarray: array{nbfield: int}}	$parameters		Hook parameters ('arrayfields', 'param', 'sortfield', 'sortorder', 'totalarray' => &$totalarray), always set on the list pages this hook acts on
	 * @param	?CommonObject																																						$object			Object of the page (a Societe on societe/list.php, a Contact on contact/list.php)
	 * @param	?string																																								$action			Not used
	 * @param	HookManager																																							$hookmanager	Hook manager (unused)
	 * @return	int																																													1 if cells were added, 0 otherwise
	 */
	public function printFieldListTitle($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		if (self::getGeocodingListContext($object) === null) {
			return 0;
		}
		$langs->loadLangs(array('openstreetmap@openstreetmap'));

		$html = '';
		// Sort field of each column: the SELECT alias of the column (osm_geocoded_sort is the computed key
		// added by printFieldListSelect). ORDER BY on a SELECT alias works on MySQL, MariaDB and PostgreSQL
		// and the names pass the sanitizers of GETPOST ('aZ09comma') and DoliDB::order().
		$sortfields = array(
			'osm.latitude' => 'osm_latitude',
			'osm.longitude' => 'osm_longitude',
			'osm.isgeocoded' => 'osm_geocoded_sort',
		);
		foreach (self::getGeocodingListFields() as $key => $fielddefinition) {
			if (empty($parameters['arrayfields'][$key]['checked'])) {
				continue;
			}
			// print_liste_field_titre() prints directly: capture its output. It translates the label (a translation key).
			// The 3rd argument is the sort field: the header becomes a sort link toggling ASC/DESC like the core columns.
			ob_start();
			print_liste_field_titre($parameters['arrayfields'][$key]['label'], $_SERVER['PHP_SELF'], $sortfields[$key], '', $parameters['param'], '', $parameters['sortfield'], $parameters['sortorder'], 'center ');
			$html .= (string) ob_get_clean();
			$parameters['totalarray']['nbfield']++;
		}
		if ($html === '') {
			return 0;
		}
		$this->resprints = $html;

		return 1;
	}

	/**
	 * Add the data cells of the geocoding columns on the rows of the lists of third parties and contacts.
	 * The column 'osm.isgeocoded' is virtual: its value is computed from the geocoding result of the row.
	 *
	 * @param	array{arrayfields: array<string,array{label: string, checked?: string|int}>, obj: mixed, i: int, totalarray: array{nbfield: int}}	$parameters		Hook parameters ('arrayfields', 'obj' => $obj, 'i' => $i, 'totalarray' => &$totalarray), always set on the list pages this hook acts on
	 * @param	?CommonObject																														$object			Object of the page (a Societe on societe/list.php, a Contact on contact/list.php)
	 * @param	?string																																$action			Not used
	 * @param	HookManager																															$hookmanager	Hook manager (unused)
	 * @return	int																																					1 if cells were added, 0 otherwise
	 */
	public function printFieldListValue($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		if (self::getGeocodingListContext($object) === null || !isset($parameters['obj'])) {
			return 0;
		}
		$langs->loadLangs(array('openstreetmap@openstreetmap'));

		$obj = $parameters['obj'];
		$html = '';
		foreach (self::getGeocodingListFields() as $key => $fielddefinition) {
			if (empty($parameters['arrayfields'][$key]['checked'])) {
				continue;
			}
			if ($key === 'osm.latitude') {
				$html .= '<td class="center">'.(isset($obj->osm_latitude) ? dol_escape_htmltag((string) $obj->osm_latitude) : '').'</td>';
			} elseif ($key === 'osm.longitude') {
				$html .= '<td class="center">'.(isset($obj->osm_longitude) ? dol_escape_htmltag((string) $obj->osm_longitude) : '').'</td>';
			} elseif (isset($obj->osm_latitude)) {
				// 'osm.isgeocoded': the address is located
				$html .= '<td class="center">'.$langs->trans('Yes').'</td>';
			} elseif (empty($obj->osm_result_code)) {
				// 'osm.isgeocoded': the address was never searched
				$html .= '<td class="center opacitymedium">'.$langs->trans('OpenStreetMapNotGeocoded').'</td>';
			} elseif ($obj->osm_result_code === 'ZERO_RESULTS') {
				$html .= '<td class="center">'.$langs->trans('OpenStreetMapMapsAddressNotFound').'</td>';
			} elseif ($obj->osm_result_code === 'NO_ADDRESS') {
				$html .= '<td class="center">'.$langs->trans('OpenStreetMapAddressNotDefined').'</td>';
			} else {
				// 'osm.isgeocoded': the search failed, the detail is in the title of the cell
				$html .= '<td class="center" title="'.dol_escape_htmltag((string) $obj->osm_result_label).'">'.$langs->trans('OpenStreetMapGeocodedError').'</td>';
			}
			if (empty($parameters['i'])) {
				$parameters['totalarray']['nbfield']++;
			}
		}
		if ($html === '') {
			return 0;
		}
		$this->resprints = $html;

		return 1;
	}
}
