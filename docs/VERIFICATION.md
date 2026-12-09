# Verification and presentation

## Repeatable tests

Run `php artisan test` from the project directory. PHPUnit uses SQLite in memory by default. Keep that test database separate from a development or hosted database. Run `npm run build` to validate production assets. On a disposable target database, use `php artisan migrate --force` and `php artisan db:seed --force` to confirm the real database driver.

The latest recorded local release run passed 58 tests and 242 assertions on PHP 8.5.12 using SQLite in memory. The Vite build and Laravel optimization completed, and migrations and production seed data also ran on an isolated MariaDB 10.11.16 database. These checks do not certify a public deployment.

The additional completion suite covers public registration role assignment, token revocation, protected profile settings, the group thresholds and API filtering, gaps in a tracking timeline, and a successful weather HTTP response with an empty payload. Existing tests include authentication, shipment transitions, exceptions, and customer isolation.

Run the Postman collection against a synthetic database only. Configure the base URL and sign in as the intended role. Create a shipment, transition it to BOOKED, add a checkpoint, create and resolve an exception, and review the list filters. Master-data create requests need an administrator. The final group deletes the demo shipment and revokes the current token, so run it after the other requests.

## UAS demo

1. Sign in as a logistics operator. Find the test shipments under each profile. Show origin and destination, then open an in-transit shipment and add a checkpoint using the present status. Show that the previous tracking history is preserved.
2. Use the A route to show Customs Hold and on-time deliveries. KPI A divides on-time deliveries by delivered shipments with a recorded arrival. Use B to show Weather Delay and the average minutes of delayed shipments. Use C to report and resolve a Documentation Issue, then show its contribution to average resolution time.
3. Set an ETA 12, 18, or 24 hours later than expected for the corresponding group. At the boundary the shipment is late but the configured threshold is not exceeded. Add one minute and observe the threshold count in the dashboard. Change a threshold as admin and verify the count recalculates.
4. Sign in as a customer. Confirm the shipment list and exception KPI use that customer's records. Demonstrate the API with the customer's token and a separate operator token.
5. Explain the path from route to request validation, controller, service, model, and database. Point at `Shipment::trackingEvents()`, the state machine, and the transaction that preserves audit and status changes. Explain how a profile changes the SLA marker, what qualifies as an on-time delivery, and why weather appears as context.

## Known limitations and future work

- Scenario route descriptions and suggested exception types support demonstration and operations. Origins and destinations are selected from the location master. The app does not infer transcontinental route constraints or exception causality from weather.
- Tile and weather availability depend on external providers. Browser and live-provider availability must be checked on the deployed site.
- Customer registration is open. Password reset by real email depends on the deployment mail configuration.
- In-app notices cover shipment status updates. Email notifications and predictive ETAs are future work.
- Production staff access and examiner demo credentials are provisioned separately from source code.
