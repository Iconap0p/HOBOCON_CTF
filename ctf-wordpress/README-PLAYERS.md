# Welcome to Hobocon CTF

A deliberately vulnerable WordPress box. Break it, find the flags, have fun.

**Flag format:** `HOBOCON{...}`

## Prerequisites: installing Docker

You need Docker and Docker Compose before any of this will run.

**Windows** — Install [Docker Desktop for Windows](https://www.docker.com/products/docker-desktop/). Requires WSL2 (Docker Desktop's installer will prompt you to enable it if it isn't already). Docker Compose is bundled in.

**macOS** — Install [Docker Desktop for Mac](https://www.docker.com/products/docker-desktop/) (choose Apple Silicon or Intel build depending on your chip). Docker Compose is bundled in.

**Linux** — Install Docker Engine via your distro's package manager, or the official convenience script:
```bash
curl -fsSL https://get.docker.com | sh
```
Docker Compose v2 ships as the `docker compose` plugin on modern installs; if `docker compose version` doesn't work, install the `docker-compose-plugin` package separately (e.g. `sudo apt install docker-compose-plugin` on Debian/Ubuntu). You'll likely also want to add your user to the `docker` group so you don't need `sudo` for every command: `sudo usermod -aG docker $USER` (log out and back in after).

Verify the install on any platform with:
```bash
docker --version
docker compose version
```

**Architecture:** works natively on both amd64 and arm64 (Apple Silicon, arm64 Linux).

## Run it

```bash
docker compose up -d
```

First boot takes ~30-60s. Check progress with:

```bash
docker compose logs -f wpcli
```

Site: http://localhost:8080
Login: `conductor` / `password1`

That's a normal, low-privilege account — a starting point, not a shortcut. Everything else on this box is fair game to find on your own.

## What you're looking at

This is a WordPress site with a handful of classic, well-known vulnerability
classes planted in it — the kind of bugs you'd find in any beginner-to-intermediate
web CTF. Nothing exotic, nothing requiring obscure tooling. Some bugs stand
alone; a couple of things on this site are connected, so pay attention to
what you read as you explore.

The blog posts on the homepage are mostly just community lore and jokes —
but not entirely. Read carefully.

## Categories to look for

Somewhere on this box, you'll find:

- SQL Injection
- Reflected XSS
- Local File Inclusion
- Unrestricted file upload
- OS Command Injection
- Open Redirect
- Insecure Direct Object Reference (IDOR)
- Broken Access Control
- CSRF
- Information disclosure (leftover files happen)
- Broken account recovery
- A real, outdated, publicly-documented plugin CVE

That's it — no further hints here. Good luck.

## Resetting

If you want a clean slate:
```bash
docker compose down -v
docker compose up -d
```

## Teardown reminder

This stack should never be reused as a real site or exposed beyond your local/lab network. When you're done, `docker compose down -v` and discard it.
