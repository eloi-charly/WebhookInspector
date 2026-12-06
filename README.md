# Webhook Inspector

A developer tool for generating temporary webhook URLs, capturing incoming HTTP requests, inspecting them, replaying them, and verifying their HMAC signatures.


## Why This Project

When integrating services such as Shopify, Stripe, or GitHub, it can be difficult to see exactly what is being sent to an endpoint: headers, payloads, and signatures.

Webhook Inspector provides a zero-configuration testing endpoint and a web interface to inspect and analyze every incoming request.

## MVP Features

| Module | Description |
|---|---|
| **Endpoints** | Generate unique URLs using cryptographically secure tokens, with configurable lifetimes of 1 hour, 24 hours (default), or 7 days. Endpoints can be disabled or deleted. |
| **Capture** | Receive GET, POST, PUT, PATCH, DELETE, and OPTIONS requests. Support JSON, XML, form data, text, and binary payloads. Preserve raw request bodies exactly as received. Default payload size limit: 1 MB. |
| **Inspection** | Browse incoming requests and inspect their details (general information, headers, query parameters, and body). Format JSON and XML payloads and mask sensitive data. |
| **Replay** | Resend a request to an authorized URL, with editable headers, body, and HTTP method. Maintain a separate replay history and implement SSRF protection. |
| **History** | Chronological sorting and filtering by HTTP method, date, and identifier. Automatically clean up expired data (24-hour retention by default). |
| **HMAC** | Verify HMAC-SHA256 and HMAC-SHA512 signatures against the raw request body. Supported results: `VALID`, `INVALID`, `NOT_FOUND`. Encrypt stored secrets. |

## Typical Workflow

1. Create an endpoint and copy its URL.
2. Configure the source application to send its webhooks to that URL.
3. View incoming requests in the web interface.
4. Replay a request to your application or verify its HMAC signature.
5. The endpoint expires automatically, and its associated data is subsequently deleted.

## Frontend assets

The interface assets are compiled with Webpack Encore. After installing the Composer dependencies, install the JavaScript dependencies and compile assets:

```sh
npm install
npm run dev
```

Use `npm run watch` during development or `npm run build` for a production build.
