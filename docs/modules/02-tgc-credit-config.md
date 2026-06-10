# Module 2 - Modal Cau Hinh TGC Credit

## Muc Tieu

Modal nay cau hinh cong thuc tinh TGC Credit va nguong tier. UI trong Figma co nut `Cau hinh Tier`, form he so trong so, form nguong diem, nut `Huy`, nut `Luu cau hinh`.

## API Su Dung

```http
GET  /api/v1/tgc-credit-config
POST /api/v1/tgc-credit-config
PUT  /api/v1/tgc-credit-config
POST /api/v1/tgc-credit-config/recalculate
```

## Luong Chinh

1. Khi mo modal, frontend goi `GET /api/v1/tgc-credit-config`.
2. Backend tra config active. Neu chua co config, backend tao config mac dinh.
3. Frontend fill input bang cac field response.
4. Khi bam `Luu cau hinh`, frontend goi `PUT /api/v1/tgc-credit-config`.
5. Backend tao config active moi va tat active config cu.
6. Neu can tinh lai diem sau khi luu, frontend goi `POST /api/v1/tgc-credit-config/recalculate`.

## Mapping Form

| UI | Field API | Y nghia |
| --- | --- | --- |
| Don gia trung binh (He so) | `averageBillWeight` | Trong so AOV. |
| So lan dat (He so) | `orderCountWeight` | Trong so tong so booking. |
| Vong doi (He so) | `lifetimeWeight` | Trong so lifecycle. |
| Lan dat gan nhat (He so) | `recencyWeight` | Trong so recency. |
| Bac (Nguong toi thieu) | `silverThreshold` | Diem toi thieu tier Bac. |
| Vang (Nguong toi thieu) | `goldThreshold` | Diem toi thieu tier Vang. |
| Bach kim (Nguong toi thieu) | `platinumThreshold` | Diem toi thieu tier Bach kim. |
| Kim cuong (Nguong toi thieu) | `diamondThreshold` | Diem toi thieu tier Kim cuong. |

## Lien Quan Module Khac

- Module 1 dung `credit` va `tier` de render bang.
- Module 3 dung `credit`, `tier`, `averageBill`, `frequency`, `orderCount` trong khoi suc chi tieu.
- Module 4 khong goi truc tiep config, nhung insight moi co the lam thay doi aggregate quan he, sau nay co the anh huong credit neu cong thuc mo rong.

## Quy Tac Backend

- Khong auth.
- Chi co mot config active tai mot thoi diem.
- `POST` va `PUT` deu co the luu config active moi.
- `recalculate` hien tai la endpoint hop dong API, tra `updated`.

## Test Can Co

- `GET` tra config mac dinh khi chua co config active.
- `POST` luu config moi.
- `PUT` cap nhat config moi va response field camelCase.
- `POST /recalculate` tra message va `updated`.
