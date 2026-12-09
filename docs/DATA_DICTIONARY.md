# CargoTrace data dictionary

The migrations define actual types and constraints. This reference explains the values and cardinalities used by the application. Datetimes are stored using the application timezone (UTC by default). Nullable coordinates must form a pair when submitted with a tracking point.

| Table | Key fields and meaning | Constraints and relationships |
| --- | --- | --- |
| users | id, name, email, password hash, role, optional verification time | Unique email. Role is admin, operator, or customer. A customer owns many shipments. A user can author many events, exceptions, and audit logs. |
| scenario_configs | code, display name, route description, delay threshold in hours, suggested exception type, KPI display name, description, active flag | Unique code. One profile can be assigned to many shipments. |
| carriers | code, name, type, contact email/phone, website, active flag | Unique code. Type is SHIPPING, AIR, or LAND. One carrier can transport many shipments. |
| locations | code, name, city, country, ISO alpha-3 country code, latitude/longitude in decimal degrees, type, active flag | Unique code. A location can be origin for many shipments, destination for many shipments, or associated with many tracking events. |
| shipments | shipment_number, customer, scenario, carrier, origin, destination, cargo type, weight in kg, volume in m³, planned departure and arrival, ETA, actual arrival, status, delay flag and minutes, severity, reason, notes | Unique shipment number. The five parent references are required. ETA, actual arrival, volume, severity, and notes may be empty. Uses Laravel soft deletion. |
| shipment_items | shipment, item name, description, quantity, weight in kg, optional volume in m³ and HS code | Each row belongs to one shipment. A shipment can contain multiple items. |
| tracking_events | shipment, optional location, author, recorded status, event type, coordinates, description, occurrence time | Many events belong to one shipment. Posted checkpoints reflect shipment status. Timestamp and ID give a stable order. |
| shipment_exceptions | shipment, reporter, type, severity, status, description, detection time, optional resolution time and notes | Many exceptions belong to one shipment. An exception is created OPEN and gains a resolution timestamp when resolved. |
| notifications | recipient, optional shipment, type, title, message, read flag and read time | Many notifications belong to one recipient. A shipment can be linked to many notifications. |
| audit_logs | actor, action, entity type and ID, old/new values, IP, user agent, timestamp | Many audit rows belong to one actor. The entity type and ID are a logical reference to multiple kinds of records. |

The [application ERD](../README.md#3-entity-relationship-diagram-database-architecture) shows the major relationships. Shipments have separate foreign keys for origin and destination even though both point to locations. Foreign keys from tracking and exception records preserve actor attribution. User accounts with referenced history should remain available so ownership and audit history can be explained.
