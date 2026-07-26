$ErrorActionPreference = 'Stop'
docker compose up -d --build db
docker compose run --rm app php tests/run.php

