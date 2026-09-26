# Domain boundary

Each capability should expose application commands and queries, not database details.

Planned modules:

- `Households`
- `Tasks`
- `Calendar`
- `Vehicles`
- `Finance`
- `Journal`
- `Notifications`
- `Devices`

Every write emits an auditable domain event such as `task.created` or `vehicle.service_due`.
