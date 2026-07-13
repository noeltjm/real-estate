# Hosting via Cloudflare Tunnel

Expose the locally-running Docker app to the internet over HTTPS — no open
ports, no public IP, no inbound firewall changes. A `cloudflared` sidecar makes
an **outbound** connection to Cloudflare's edge, which routes your hostname to
the `app` container (`http://app:8080`) over the Docker network.

```
Browser ──HTTPS──▶ Cloudflare edge ──tunnel──▶ cloudflared ──http://app:8080──▶ app (nginx)
```

## Option A — Named tunnel with your own domain (recommended)

**Prerequisites:** a Cloudflare account and a domain whose nameservers point to
Cloudflare (added as a zone in your dashboard).

1. **Create the tunnel.** In the Cloudflare **Zero Trust** dashboard →
   **Networks → Tunnels → Create a tunnel → Cloudflared**. Name it
   (e.g. `estatehub`) and **copy the token** it shows (a long `eyJ…` string).

2. **Add a public hostname** for the tunnel:
   - **Subdomain:** `app` (or whatever you like)
   - **Domain:** `yourdomain.com`
   - **Type:** `HTTP`
   - **URL:** `app:8080`  ← the Docker service name + container port

3. **Configure the app.** In your project `.env`:

   ```dotenv
   APP_URL=https://app.yourdomain.com
   TUNNEL_TOKEN=eyJ...your-token...
   ```

   `APP_URL` must be the public HTTPS hostname — it's used to build asset and
   uploaded-image URLs. (Laravel already trusts the tunnel proxy, so it detects
   HTTPS and issues secure cookies.)

4. **Start everything, including the tunnel:**

   ```bash
   docker compose --profile tunnel up -d --build
   ```

5. Visit **https://app.yourdomain.com**. Done.

To stop just the tunnel: `docker compose stop cloudflared`.

## Option B — Quick tunnel (no account/domain, throwaway URL)

Good for a quick demo or sharing a link. Gives a random `*.trycloudflare.com`
URL and needs **no Cloudflare account, domain, or token**.

The app must already be running (`docker compose up -d`). Then start the tunnel
attached to the same Docker network:

```bash
# Start the tunnel in the background
docker run -d --name re_quick_tunnel --network real-estate_app \
  cloudflare/cloudflared:latest tunnel --url http://app:8080

# Print the public URL it assigned
docker logs re_quick_tunnel 2>&1 | grep -oE 'https://[a-z0-9-]+\.trycloudflare\.com'
```

Open the printed URL (e.g. `https://random-words.trycloudflare.com`) — browsing,
**image uploads, and existing photos all work out of the box**.

> **No `APP_URL` change needed.** Uploaded images are served with **relative**
> URLs (`/storage/...`, configured via `FILESYSTEM_PUBLIC_URL` in
> `config/filesystems.php`), so they resolve against whatever host is serving
> the page — including the random tunnel URL. This is why the quick tunnel "just
> works" even though its URL changes on every run.
>
> `APP_URL` still only matters for **absolute** links generated server-side
> outside a request (e.g. queued email links). For normal browsing over a quick
> tunnel you can leave it at the local default.

Stop the tunnel when done:

```bash
docker rm -f re_quick_tunnel
```

> Quick-tunnel URLs are **random and temporary** — they change on every restart
> and Cloudflare may expire them. For a stable address use Option A.

## Notes

- **Trusted proxy:** `bootstrap/app.php` trusts all proxies and honours
  `X-Forwarded-Proto`, so Laravel generates `https://` links and secure cookies
  behind the tunnel. Only `cloudflared` reaches the app on the internal network.
- **Images use relative URLs** (`/storage/...`), so they load on any host
  regardless of `APP_URL` — no need to match it to the tunnel URL. Set `APP_URL`
  (Option A) only for stable, server-generated absolute links (e.g. emails).
- **No port mapping needed.** You can remove the `ports: ["8080:8080"]` mapping
  from the `app` service when serving purely through the tunnel; the tunnel
  reaches `app:8080` over the Docker network regardless.
- **Production hardening:** set `APP_ENV=production` and `APP_DEBUG=false`, and
  consider putting the hostname behind Cloudflare Access (Zero Trust) if it
  should not be public.
