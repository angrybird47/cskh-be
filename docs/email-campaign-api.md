# Email Campaign API

Pham vi: API Laravel gui email hang loat bang queue.

## Dieu Kien Van Hanh

Bat buoc dung queue bat dong bo khi gui nhieu khach:

```env
QUEUE_CONNECTION=database
QUEUE_FAILED_DRIVER=database-uuids
```

Chay worker:

```bash
php artisan queue:work database --queue=emails --tries=5 --timeout=120
```

Neu worker dung/crash, job con lai van nam trong bang `jobs`. Neu job loi qua so lan retry, Laravel ghi vao `failed_jobs`, dong thoi bang `email_campaign_recipients` ghi `status=failed` va `last_error`.

## Them Hoac Sua Cau Hinh Va Day Queue

```http
POST /api/v1/email-campaigns
```

Day la API upsert:

- Khong gui `id`: tao cau hinh moi, HTTP `201`.
- Gui `id`: cap nhat cau hinh co ID do, HTTP `200`.
- Khi sua voi `dispatchNow=true`, recipient cua lan gui cu duoc xoa va queue duoc tao lai theo noi dung moi.

Payload:

```json
{
  "id": 2,
  "name": "CSKH hang thang",
  "frequency": "monthly",
  "sendTime": "09:00",
  "channel": "email",
  "rankContents": [
    {
      "rank": "silver",
      "subject": "Xin chao {name}",
      "message": "Noi dung gui khach hang bac"
    },
    {
      "rank": "gold",
      "subject": "Xin chao {name}",
      "message": "Noi dung gui khach hang vang"
    },
    {
      "rank": "platinum",
      "subject": "Xin chao {name}",
      "message": "Noi dung gui khach hang bach kim"
    },
    {
      "rank": "diamond",
      "subject": "Xin chao {name}",
      "message": "Noi dung gui khach hang kim cuong"
    }
  ],
  "isActive": true,
  "dispatchNow": true
}
```

Field:

| Field | Gia tri |
| --- | --- |
| `id` | Bo trong khi them; gui ID campaign khi sua. |
| `rankContents` | Mang bat buoc gom du 4 rank: `silver`, `gold`, `platinum`, `diamond`. |
| `frequency` | `once`, `daily`, `weekly`, `monthly` |
| `sendTime` | `HH:mm` |
| `channel` | Hien tai chi ho tro `email` |
| `rankContents[].subject`, `rankContents[].message` | Noi dung rieng theo rank; ho tro `{name}`, `{rank}`, `{email}`. |
| `dispatchNow` | `true` thi tao job dispatch ngay; `false` chi luu cau hinh |

Curl gui ca 4 rank:

```bash
curl --location 'http://datn-core.keng:6789/api/v1/email-campaigns' \
--header 'Accept: application/json' \
--header 'Content-Type: application/json' \
--data '{
  "name": "CSKH hang thang",
  "frequency": "monthly",
  "sendTime": "09:00",
  "channel": "email",
  "rankContents": [
    {"rank":"silver","subject":"Xin chao {name}","message":"Noi dung cho hang Bac"},
    {"rank":"gold","subject":"Xin chao {name}","message":"Noi dung cho hang Vang"},
    {"rank":"platinum","subject":"Xin chao {name}","message":"Noi dung cho hang Bach kim"},
    {"rank":"diamond","subject":"Xin chao {name}","message":"Noi dung cho hang Kim cuong"}
  ],
  "isActive": true,
  "dispatchNow": true
}'
```

Response:

```json
{
  "data": {
    "id": 1,
    "targetRank": "diamond",
    "frequency": "monthly",
    "sendTime": "09:00",
    "channel": "email",
    "subject": "Xin chao {name}",
    "message": "Cam on {name} da dong hanh. Hang hien tai cua anh/chi la {rank}.",
    "rankContents": {
      "silver": {
        "subject": "Xin chao {name}",
        "message": "Cam on {name} da dong hanh. Hang hien tai cua anh/chi la {rank}."
      },
      "gold": {
        "subject": "Xin chao {name}",
        "message": "Cam on {name} da dong hanh. Hang hien tai cua anh/chi la {rank}."
      },
      "platinum": {
        "subject": "Xin chao {name}",
        "message": "Cam on {name} da dong hanh. Hang hien tai cua anh/chi la {rank}."
      },
      "diamond": {
        "subject": "Xin chao {name}",
        "message": "Cam on {name} da dong hanh. Hang hien tai cua anh/chi la {rank}."
      }
    },
    "status": "queued",
    "stats": {
      "total": 0,
      "pending": 0,
      "queued": 0,
      "sending": 0,
      "sent": 0,
      "failed": 0
    }
  }
}
```

`rankContents` tach noi dung theo 4 key rank de frontend render. Hien tai moi rank dung chung
`subject` va `message`, dung theo yeu cau cau hinh chung cho tat ca rank. Hai field goc
`subject` va `message` van duoc giu nguyen de tuong thich voi client cu.

## Xem Trang Thai

```http
GET /api/v1/email-campaigns/{campaign}
```

Response cua API xem trang thai cung co `rankContents` giong response tao campaign.

Dung `stats` de doi soat:

- `total`: tong recipient da tao.
- `queued`: dang cho worker gui.
- `sending`: dang gui.
- `sent`: da gui thanh cong.
- `failed`: loi sau khi het retry.

Voi 100.000 khach, `total` se tang dan khi job dispatch dang chunk du lieu.

## Dispatch Lai Campaign

```http
POST /api/v1/email-campaigns/{campaign}/dispatch
```

Dung khi da tao campaign voi `dispatchNow=false` hoac muon day queue lai. Backend co unique `campaign_id + customer_id`, nen khong tao trung recipient cho cung campaign.

## Retry Recipient Loi

```http
POST /api/v1/email-campaigns/{campaign}/retry
```

Endpoint nay lay recipient `failed` hoac `pending`, dua ve `queued`, xoa `last_error`, va day lai job gui email.

## Check Bang DB

```sql
SELECT status, COUNT(*) total
FROM email_campaign_recipients
WHERE campaign_id = 1
GROUP BY status;
```

```sql
SELECT *
FROM email_campaign_recipients
WHERE campaign_id = 1 AND status = 'failed'
ORDER BY failed_at DESC;
```
