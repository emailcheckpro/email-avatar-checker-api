# Email Avatar Check API | EmailCheckPro

Check whether a Gmail, Yandex or Mail.ru address has a public avatar, and get the image URL when it does. This is the official EmailCheckPro example repository for synchronous single and multi checks (up to 50 emails per request), with runnable clients in seven languages.

- **API documentation:** https://emailcheckpro.com/api-docs
- **API base URL:** `https://api.emailcheckpro.com`
- **Authentication:** `X-API-Key` header
- **Get an API key:** https://emailcheckpro.com/register?utm_source=github&utm_medium=referral&utm_campaign=emailcheckpro_email-avatar-checker-api
- **Pricing:** https://emailcheckpro.com/pricing

Use `avatar` for photo availability. The compatibility field `registered` mirrors `avatar`. Neither establishes mailbox ownership. Replace the fictional example.com addresses with authorized Gmail, Yandex or Mail.ru addresses before testing.

## Products in this repository

| Product | Code | How it runs | Input | Product page |
|---|---|---|---|---|
| Email Avatar Check | `email_avatar` | Synchronous (single or multi) | email address | https://emailcheckpro.com/products/email_avatar |

## Email Avatar Check (`email_avatar`)

Check whether a Gmail, Yandex or Mail.ru address has a public avatar, and get the image URL when it does.

### Single check — `POST /api/v1/check`

```bash
curl -X POST "https://api.emailcheckpro.com/api/v1/check" \
  -H "X-API-Key: sk_your_api_key" \
  -H "Content-Type: application/json" \
  -d '{ "service_type": "email_avatar", "identifier": "user0001@example.com" }'
```

**Has avatar**

```json
{
  "code": 0,
  "msg": "ok",
  "data": {
    "service_type": "email_avatar",
    "identifier": "user0001@example.com",
    "registered": true,
    "avatar": true,
    "avatar_url": "https://cdn.example.com/avatar.jpg"
  }
}
```

**No avatar**

```json
{
  "code": 0,
  "msg": "ok",
  "data": {
    "service_type": "email_avatar",
    "identifier": "user0002@example.com",
    "registered": false,
    "avatar": false,
    "avatar_url": ""
  }
}
```

| Field | Type | Description |
|---|---|---|
| `registered` | boolean | Same value as avatar: true when the address has a public avatar. Kept for compatibility. |
| `avatar` | boolean | Whether the address has a public avatar. A Gmail account that uses the default picture counts as having one. |
| `avatar_url` | string | The avatar URL; empty when there is no avatar. |

### Multi check — `POST /api/v1/batch-check`

Send 1–50 emails with one `service_type`. Results keep the input order and each item is billed on its own.

```bash
curl -X POST "https://api.emailcheckpro.com/api/v1/batch-check" \
  -H "X-API-Key: sk_your_api_key" \
  -H "Content-Type: application/json" \
  -d '{ "service_type": "email_avatar", "identifiers": ["user0001@example.com", "user0002@example.com", "not-an-email"] }'
```

```json
{
  "code": 0,
  "msg": "ok",
  "data": {
    "service_type": "email_avatar",
    "total": 3,
    "succeeded": 2,
    "failed": 1,
    "results": [
      {
        "identifier": "user0001@example.com",
        "exists": true,
        "registered": true,
        "avatar": true,
        "avatar_url": "https://cdn.example.com/avatar.jpg"
      },
      {
        "identifier": "user0002@example.com",
        "exists": true,
        "registered": false,
        "avatar": false,
        "avatar_url": ""
      },
      {
        "identifier": "not-an-email",
        "exists": false
      }
    ]
  }
}
```

| Field | Type | Description |
|---|---|---|
| `exists` | boolean | Whether this email produced a result. false means the format was invalid, the result was undetermined, or the check failed; when false, none of the fields below are present. |
| `registered` | boolean | Same value as avatar: whether the address has a public avatar. Present only when exists is true. |
| `avatar` | boolean | Whether the address has a public avatar. A Gmail account that uses the default picture counts as having one. |
| `avatar_url` | string | The avatar URL; empty when there is no avatar. |

`exists: false` means the item has no result (invalid format, undetermined or failed). Never read it as a negative answer.

## Limits, timeouts and errors

- **5 requests in flight per user.** Single and multi checks share this limit; a multi request counts as one request. Only one multi check per account runs at a time.
- **Timeouts:** 60 seconds for a single check, 300 seconds for a multi check. A timed-out multi check fails as a whole and is refunded in full.
- Undetermined results return HTTP `422` with code `42200` and are not charged.
- `GET /api/v1/balance` returns the balance in USD micros (`data.balance_micros`, 1,000,000 = USD 1).

| Code | Meaning |
|---|---|
| `40000` | Unsupported service type or conflicting request fields |
| `40001` | Invalid JSON body |
| `40002` | Invalid email |
| `40100` | Missing or invalid API key |
| `40200` | Insufficient balance |
| `42200` | The email could not be determined at this time; no data, not charged |
| `42900` | A usage quota is exhausted, or there are too many unfinished orders |
| `42901` | All five in-flight slots are busy, or a multi check is already running; not charged, honor `Retry-After` |
| `50303` | At capacity right now; not charged, retry after `Retry-After` seconds |
| `50400` | Did not finish within its timeout; not charged |
| `50300` | Validation service maintenance |

Do not blindly repeat a request after an uncertain client-side timeout; check your balance or task first.

## Runnable examples in seven languages

Every client reads the key from `EMAILCHECKPRO_API_KEY` and supports `MODE` = `single`, `batch`.

| Language | Folder | Run |
|---|---|---|
| Python | [`examples/python`](examples/python) | `python3 client.py` |
| Node.js | [`examples/nodejs`](examples/nodejs) | `node client.js` |
| Go | [`examples/go`](examples/go) | `go run .` |
| Java | [`examples/java`](examples/java) | `java Client.java` |
| C# | [`examples/csharp`](examples/csharp) | `dotnet run` |
| PHP | [`examples/php`](examples/php) | `php client.php` |
| Shell / curl | [`examples/shell`](examples/shell) | `./client.sh` |

`examples/emails.txt` contains reserved example identifiers that only show the file format. Use your own authorized list.

## Frequently asked questions

### Does `exists: false` mean the account does not exist?

No. It means this item could not be evaluated. Only interpret the product fields when `exists` is true.

### Where is the price?

See the [EmailCheckPro pricing page](https://emailcheckpro.com/pricing). This repository does not hard-code prices.

## Official resources and responsible use

- Documentation: https://emailcheckpro.com/api-docs
- Registration: https://emailcheckpro.com/register?utm_source=github&utm_medium=referral&utm_campaign=emailcheckpro_email-avatar-checker-api
- Pricing: https://emailcheckpro.com/pricing
- OpenAPI contract: [`openapi.yaml`](openapi.yaml) · Machine-readable facts: [`product.json`](product.json) · [`llms.txt`](llms.txt)
- License: [MIT](LICENSE) for the sample code

Process only identifiers you are authorized to check and follow applicable privacy laws and platform terms.

---

*Last reviewed: 2026-12-14 · Maintained by EmailCheckPro.*
