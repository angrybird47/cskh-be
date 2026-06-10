# Customer Tier API

Cap nhat rank theo ID khach hang. API chi thay doi cot `customer_metrics.tier`.

```http
PATCH /api/v1/customers/{customer}/tier
```

Gia tri hop le: `silver`, `gold`, `platinum`, `diamond`.

```bash
curl --location --request PATCH 'http://datn-core.keng:6789/api/v1/customers/1/tier' \
--header 'Accept: application/json' \
--header 'Content-Type: application/json' \
--data '{
  "tier": "diamond"
}'
```

Response tra lai ho so khach hang, trong do `data.tier` la rank moi.

- Customer ID khong ton tai: HTTP `404`.
- Tier khong hop le: HTTP `422`.
- Customer chua co dong `customer_metrics`: HTTP `404`.
