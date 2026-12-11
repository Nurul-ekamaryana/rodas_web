# RODAS PUPR — Web Admin

Web Admin is the existing Laravel application for the RODAS PUPR project. It includes the Admin login, role-protected module pages, GIS map, and Sanctum-protected Admin API.

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js and npm
- Database configured in the existing local `.env`

Do not copy credentials into this document or commit the `.env` file.

## Run locally

From PowerShell:

```powershell
Set-Location 'C:\SEMESTER 5\PROJECT3\apk_rodas\apk_rodas\web_rodas'
composer install
npm install
npm run build
php artisan migrate:status
php artisan db:show
php artisan serve --host=127.0.0.1 --port=8000
```

The additive RODAS migrations have been applied to the configured `pupr_jalan` database. For another environment, back up and review the target database before running:

```powershell
php artisan migrate
php artisan rodas:import-road-network --dry-run
php artisan rodas:import-road-network
```

The source import has been completed for all 298 road features. The command upserts by road number and never removes existing rows; its dry run validates the source without database writes. Do not run migrations or imports against a shared database without approval.

Open `http://127.0.0.1:8000/admin/login` and sign in with an existing Admin account. The application uses Laravel session authentication and checks the Admin role on every `/admin/*` page.

## Admin pages

- `/admin/dashboard` — API-backed system summary and mini-map.
- `/admin/road-map` — full road network map, condition filters, report markers, and explicit report-to-road matching.
- `/admin/petugas`, `/admin/damage-reports`, `/admin/verifications`, `/admin/assignments`, `/admin/field-surveys`, `/admin/road-handlings`, and `/admin/handling-documents` — separate operational modules using the existing Admin API.
- `/admin/reports` — period-filtered damage-report totals and current road/handling aggregates.
- `/admin/profile` — reads the authenticated profile.

The profile API currently has no update/password endpoint, and the backend has no PDF/Excel export endpoint. Those actions are therefore not presented as working controls. The reports module uses existing aggregation and listing APIs; it does not create static or dummy records. Frontend assets are built with the project's existing Vite/Tailwind dependencies using `npm run build`.

## GIS data

The map uses `public/data/jaringan-jalan-subang.geojson`, converted from the original `Tracer_JlKabsubang_2024_Laye.kmz`. The source KMZ is retained unchanged. The GeoJSON contains 298 LineString features, 20,737 coordinates, and the `NO_RUAS_1`, `NM_RUAS_1`, `Status_1`, and `Panjang_KM` attributes. Its coordinates use the GeoJSON WGS84 longitude/latitude convention.

The source GeoJSON supplies the map geometry; condition and report data are overlaid from the API when available. If the API cannot be reached, the network remains visible without fabricated condition values. A road's condition is the most recent **verified field survey** linked to that road; reports alone never color an entire road. Report-to-road candidates use a configurable local-projection distance tolerance (`RODAS_ROAD_MATCH_TOLERANCE_METERS`, default 30 m), and a report remains a separate marker until an Admin confirms a road.

The road-name/number and road-classification filters, condition filter, report date filters, layer toggles, road/report popups, candidate matching, and confirmation action are available on `/admin/road-map`. Frontend styles/scripts are built with Vite; Leaflet and OpenStreetMap tiles require an internet connection.

## Database and backend integration

The requested previous path `C:\SEMESTER 5\PROJECT3\RODAS-PUPR\rodas-backend` was not found. The confirmed backend is this `web_rodas` Laravel project. The existing `roles` and `users` data were retained. Six domain tables are now present: `road_segments`, `damage_reports`, `assignments`, `field_surveys`, `road_handlings`, and `handling_documents`. Standard Laravel cache, queue, Sanctum token, session, and migration tables remain in place. A password-reset-token table is not present because the application has no password-reset route or flow.

Report lifecycle (`open`/`resolved`) is independent of `verification_status` (`pending`/`verified`/`rejected`). Survey lifecycle currently starts at `submitted`, separately from its verification status. Only a verified field survey supplies a road condition; `condition` is constrained to the four supported categories and `severity` remains separate source text. Road-handling records include `handling_type`; handling documents include `category` (`before`, `progress`, or `result`) and `caption` for the description.

- `GET /api/admin/dashboard/stats`, `GET /api/admin/gis/roads`, and `GET /api/admin/gis/reports`
- `GET /api/admin/gis/reports/{id}/road-candidates` and `PATCH /api/admin/gis/reports/{id}/road`
- CRUD for `/api/admin/petugas`, `/api/admin/assignments`, and `/api/admin/road-handlings`
- Report listing at `/api/admin/gis/reports`; create/update/delete and verification under `/api/admin/reports`
- Read/verification for `/api/admin/field-surveys`, report photos at `/api/admin/reports/{id}/photo`, and private handling-document endpoints under `/api/admin`
- Petugas-only `/api/petugas/roads` serves the road GeoJSON used by the Mobile map. `/api/petugas/assignments` and `/api/petugas/reports` return only the authenticated user's records; `DELETE /api/petugas/reports/{fieldSurvey}` removes only the signed-in Petugas's report and its stored photo. Survey/report image uploads require valid JPEG/PNG/WebP files and GPS coordinates.

All `/api/admin/*` routes require Sanctum authentication and the Admin role. `/api/petugas/*` routes require Sanctum authentication and the Petugas role and scope data to the signed-in Petugas. Dashboard API requests use same-origin session authentication; include the local host in `SANCTUM_STATEFUL_DOMAINS` if it is not already configured. The `severity` field is preserved as source text; only the four canonical `condition` values on a verified FieldSurvey feed road-condition counts and colors.

No seed data, dummy reports, surveys, or handling rows were added. The imported roads are the only new operational rows. CRUD screens load real API responses; report/survey/handling datasets will populate when Admin/Petugas use the API. Report period filtering uses the existing `from`/`to` parameters; condition and handling aggregates are current totals because the API does not expose period-specific versions.

The Flutter client displays the same road network and latest survey conditions on its Petugas map through the authenticated `GET /api/petugas/roads` endpoint. Assignment, GPS, camera, and survey workflow integration remains separate. No Flutter dependencies or platform permissions were changed for the road-map integration.
