-- ===================================================================
-- This program is free software; you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation; either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program. If not, see <http://www.gnu.org/licenses/>.
-- ===================================================================

ALTER TABLE llx_openstreetmap_route_stop ADD INDEX idx_openstreetmap_route_stop_route (fk_route, position);
ALTER TABLE llx_openstreetmap_route_stop ADD CONSTRAINT fk_openstreetmap_route_stop_route FOREIGN KEY (fk_route) REFERENCES llx_openstreetmap_route (rowid);
