# Menedzer skryptow JSON

Projekt pozwala na:

- rejestracje i logowanie uzytkownikow,
- dodawanie, wyswietlanie, edycje i usuwanie skryptow JSON,
- filtrowanie i sortowanie skryptow,
- pobieranie skryptow jako pliki .json,
- importowanie stanow gry,
- przegladanie i usuwanie zaimportowanych stanow gry,
- generowanie prostych statystyk graczy i edycji.

Aplikacja jest podzielona na trzy kontenery:

- `frontend` - statyczny frontend HTML/CSS/JavaScript,
- `backend` - REST API w PHP/Apache,
- `db` - baza danych MariaDB.

## Technologie

- PHP 8.2
- MariaDB 11
- HTML, CSS, JavaScript
- Docker
- Docker Compose

## Uruchomienie przez Docker Compose

docker compose up --build

Po uruchomieniu:

Frontend: http://localhost:8080
Backend API: http://localhost:8081
Baza danych: localhost:3306

## Uruchomienie przez Docker CLI

### Budowanie obrazów z katalogów źródłowych

docker build -f backend/Dockerfile -t projekt-backend ./backend
docker build -f frontend/Dockerfile -t projekt-frontend ./frontend

### Utwórz wspólną sieć dla kontenerów (przydatne na laboratoriach)

docker network create projekt-net

### Uruchom bazę danych

docker run -d --name projekt-db --network projekt-net -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=users -p 3306:3306 -v projekt_db_data:/var/lib/mysql -v ./database/init.sql:/docker-entrypoint-initdb.d/init.sql mariadb:11

### Uruchom backend

docker run -d --name projekt-backend --network projekt-net -p 8081:80 -e DB_HOST=projekt-db -e DB_USER=root -e DB_PASSWORD=root -e DB_NAME=users -e FRONTEND_ORIGIN=http://localhost:8080 projekt-backend

### Uruchom frontend

docker run -d --name projekt-frontend --network projekt-net -p 8080:80 projekt-frontend

## Struktura projektu

backend/
  Dockerfile
  html/
    index.php
  klasy/
    Baza.php
    GameState.php
    Script.php
    User.php
    UserManager.php
  Reminder/
    team.json

frontend/
  Dockerfile
  index.html
  api.js
  app.js
  authView.js
  scriptsView.js
  gameStatesView.js
  statsView.js
  utils.js
  css/
    style.css
    viewScript.css
  fonts/
  textures/
  Reminder/
    team.json

database/
  init.sql

Przykładowe Pliki Json/

docker-compose.yml
.env

## Opis struktury

`frontend/` zawiera statyczna aplikacje uzytkownika. Plik `index.html` laduje modul `app.js`, a pozostale pliki JavaScript odpowiadaja za konkretne widoki aplikacji.

`backend/html/index.php` jest glownym plikiem REST API. Obsluguje endpointy logowania, rejestracji, skryptow, stanow gry i statystyk.

`klasy/` zawiera klasy PHP z logika aplikacji i operacjami na bazie danych.

`database/init.sql` zawiera schemat bazy danych. Tworzy tabele `users`, `logged_in_users`, `scripts` oraz `game_states`.

`docker-compose.yml` definiuje trzy kontenery: frontend, backend i baze danych.

`.env` zawiera zmienne konfiguracyjne uzywane przez kontenery, np. dane polaczenia z baza.

## Baza danych

Projekt wykonuje operacje CRUD na tabelach:

- `scripts`,
- `game_states`.
- `users`,
- `logged_in_users`.

Plik `database/init.sql` jest montowany do kontenera MariaDB jako:

/docker-entrypoint-initdb.d/init.sql

Dzieki temu schemat bazy jest tworzony automatycznie przy pierwszym uruchomieniu pustego wolumenu bazy.
