# Achievements and rental reviews

Deploy the API and run `php artisan migrate` before releasing the updated app.
The migration installs the badge catalog and review table; existing awards and
catalog records are retained. No demo data seeding is needed in production.

## Achievements

Accepted recordings with a saved GPS route, positive distance and moving time,
and a finish time in the past count towards badges. All ride purposes count
towards distance, ride counts and streaks. Only replacement trips count towards
carbon savings, using the server's existing CO₂ estimates.

Badges: first ride, 10 km, 10 rides, seven consecutive riding days, 100 km,
10 kg estimated CO₂ avoided, and 50 rides. Streaks use Asia/Colombo dates;
a current streak remains active through the following day. Streak badge progress
uses the longest recorded streak, so previously earned progress is retained.

The API records each unlock once, with the qualifying ride and its finish time.
It evaluates progress after recording rides and when fetching achievements or
the dashboard, including historical recordings. Badges do not mint Green Points
or alter the Green Index. `GET /achievements` returns progress, unlock dates,
current streak, lifetime points and the closest locked badge. The dashboard
returns three badge previews, prioritizing unlocked badges.

## Reviews

Authenticated endpoints:

- `GET /rental-bikes/{bike}/reviews` and `/rental-shops/{shop}/reviews`: ten per
  page, rating summary, caller's review and eligibility.
- `PUT` on either endpoint: create or edit the caller's review; integer rating
  1–5, optional plain-text comment up to 1,000 characters.
- `DELETE` on either endpoint: delete only the caller's review.

A completed rental belonging to the caller is required. Bicycle reviews require
that exact bicycle; shop reviews require a bicycle from that shop. Providers
cannot review their own shop or bicycles. The server chooses the completed
reservation; the client cannot select a different reviewer or reservation.
Completion is required even if a booking's scheduled end has already passed.

Each rider has one editable review per bicycle and one per shop, regardless of
repeat bookings. Unique constraints, target row locks, transactions and write
throttling protect retries and concurrent updates. Bicycle and shop ratings are
separate aggregates recalculated when their reviews change. Existing rating
fields continue to supply listings and detail screens.

Public review responses expose the reviewer's display name, rating, comment and
date, without contact information or booking IDs. Account deletion anonymizes
reviews and removes their booking reference while retaining the rating history.
Past customers can access reviews for their completed rentals even if the
catalog item has since been archived or unpublished.

The app uses one shared review screen and editor, with entry points on bicycle
and shop details and completed reservation cards. Saving/deleting invalidates
catalog caches; returning to a detail screen reloads its current rating.
