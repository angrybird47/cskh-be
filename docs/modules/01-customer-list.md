# Module 1 - Man Danh Sach Khach Hang

## Muc Tieu

Man nay la man tong quan CSKH. Nguoi dung xem danh sach khach hang, tim kiem, loc theo tier, loc theo muc quan he, loc theo diem cham, va bam `Xem` de mo drawer ho so.

Man nay khong xu ly auth, khong tao booking, khong co dashboard.

## API Su Dung

```http
GET /api/v1/customers
POST /api/v1/customers
PUT /api/v1/customers/{customer}
DELETE /api/v1/customers/{customer}
GET /api/v1/customers/{customer}
```

## Luong Chinh

1. Frontend goi `GET /api/v1/customers?per_page=50`.
2. Backend tra `data`, `links`, `meta` theo Laravel paginator.
3. UI render bang voi cac cot: STT, Khach hang, Tier, Moi quan he, Process - CSKH, Outcome - Khach hang, Credit, AOV, Tan suat, Lan dat cuoi, Xem.
4. Khi nhap o tim kiem, frontend goi lai API voi `search`.
5. Khi chon filter, frontend goi lai API voi `tier`, `relationship_stage`, hoac `touchpoint`.
6. Nut `Xem` lay `id` cua dong va goi module 3: `GET /api/v1/customers/{id}`.

## Mapping Du Lieu Chinh

| UI | Field API | Ghi chu |
| --- | --- | --- |
| STT | Tinh tu `meta.current_page`, `meta.per_page` | Khong dung `id` lam so thu tu. |
| Ten | `data[].name` | Dong dam trong cot Khach hang. |
| Phone | `data[].phone` | Dong nho duoi ten. |
| Tier | `data[].tier` | Render icon/label silver/gold/platinum/diamond. |
| Moi quan he | `data[].interactionStage` | 1-6. |
| Process icons | `data[].process.*Count` | 5 chi so process. |
| Outcome icons | `data[].outcome.*Count` | 6 chi so outcome. |
| Credit | `data[].credit` | Hien mau xanh. |
| AOV | `data[].averageBill` | Frontend format VND. |
| Tan suat so | `data[].frequency` | Hien `x/thang`, giu lai cho logic cu. |
| Tan suat ngay hien thi | `data[].frequencyAt` | `dd/mm/YYYY`. |
| Lan dat cuoi | `data[].lastOrder` | `dd/mm/YYYY`. |

## CRUD Khach Hang

CRUD trong module nay chi quan ly thong tin khach hang va preference tags hien trong Figma. Khong tao booking, khong tao service potential.

Payload tao/sua gom:

- `name`
- `phone`
- `email`
- `status`
- `frequency`
- `frequencyAt`
- `lastOrder`
- `profile`
- `preference_tags`

`frequency` luu vao `customer_metrics.frequency`. `frequencyAt` luu vao `customer_metrics.frequency_at`. `lastOrder` luu vao `customer_metrics.last_order_at`. Hai cot timestamp response van format `dd/mm/YYYY`. Khi tao moi khong gui `frequencyAt` va `lastOrder`, DB tu lay thoi gian hien tai lam mac dinh.

Trong `profile`, man tao/sua co the gui them cac field cua khoi "Thong tin he thong phan tich" de man 3 hien ngay ca khi khach chua co booking:

| Field gui len | Luu DB | Man hien thi |
| --- | --- | --- |
| `profile.timePreference` | `customer_profiles.time_preference` | Man 3 - Khung gio. |
| `profile.venueTypes[]` | `customer_profiles.venue_types` | Man 3 - Loai hinh. |
| `profile.groupSize` | `customer_profiles.group_size` | Man 3 - So nguoi. |
| `profile.advanceBooking` | `customer_profiles.advance_booking` | Man 3 - Dat truoc. |

Sau khi tao/sua/xoa, frontend goi lai `GET /api/v1/customers` de refresh bang.

## Lien Quan Module Khac

- Module 2: `tier` va `credit` trong bang phu thuoc config TGC.
- Module 3: nut `Xem` mo drawer ho so.
- Module 4: khi them/sua/xoa insight, `process.insightUpdateCount` luon bang so ban ghi insight that cua khach, `interactionStage`, timeline co the thay doi, nen man list can refresh.

## Test Can Co

- List khach hang tra du cot can render.
- Search theo ten/phone.
- Filter theo `tier`, `relationship_stage`, `touchpoint`.
- Tao/sua/xoa khach hang.
- Khong yeu cau Bearer token.
