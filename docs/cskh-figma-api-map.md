# My CSKH - API Map Theo 4 Man Figma

Ngay cap nhat: 2026-06-03

Nguon doi chieu: https://distort-core-22509109.figma.site/

Pham vi: backend khong co auth, chi phuc vu 4 man trong Figma:

1. Danh sach khach hang.
2. Modal cau hinh TGC Credit.
3. Drawer ho so khach hang.
4. Modal them ghi nhan insight.

Tai lieu module chi tiet:

| Man | File module | Vai tro |
| --- | --- | --- |
| 1 | `docs/modules/01-customer-list.md` | Danh sach, search/filter, CRUD khach hang, nut mo drawer. |
| 2 | `docs/modules/02-tgc-credit-config.md` | Doc/luu cau hinh cong thuc TGC Credit va nguong tier. |
| 3 | `docs/modules/03-customer-profile-drawer.md` | Ho so chi tiet, metric, analysis, insight timeline, booking history dang doc. |
| 4 | `docs/modules/04-add-insight-modal.md` | Select source, tao/sua/xoa ghi nhan insight, side effects vao metric/process/timeline. |

## Ban Do API Theo Man

| Man Figma | Hanh dong UI | API | Status chuan | Ghi chu |
| --- | --- | --- | --- | --- |
| 1 - Danh sach | Load bang | `GET /api/v1/customers` | 200 | Tra collection co `data`, `links`, `meta`. |
| 1 - Danh sach | Search/filter | `GET /api/v1/customers?search=&tier=&relationship_stage=&touchpoint=` | 200 | Goi lai API list moi khi filter thay doi. |
| 1 - Danh sach | Tao khach hang neu UI co form quan ly | `POST /api/v1/customers` | 201 | Tra `data` cua khach vua tao. |
| 1 - Danh sach | Sua khach hang | `PUT /api/v1/customers/{customer}` | 200 | Tra `data` sau update. |
| 1 - Danh sach | Xoa khach hang | `DELETE /api/v1/customers/{customer}` | 200 | Tra `message`. |
| 1 - Danh sach | Cap nhat cot Process/Outcome | `PUT /api/v1/customers/{customer}/process-outcome` | 200 | Sua cac count icon xanh/duong trong bang. |
| 1 -> 3 | Bam `Xem` | `GET /api/v1/customers/{customer}` | 200 | Mo drawer chi tiet. |
| 2 - TGC config | Mo modal | `GET /api/v1/tgc-credit-config` | 200 | Neu chua co config active, backend tao default. |
| 2 - TGC config | Luu lan dau | `POST /api/v1/tgc-credit-config` | 201 | Tao config active moi. |
| 2 - TGC config | Cap nhat | `PUT /api/v1/tgc-credit-config` | 200 | Tao config active moi va deactivate config cu. |
| 2 - TGC config | Tinh lai diem | `POST /api/v1/tgc-credit-config/recalculate` | 200 | Tra `updated`. |
| 3 - Drawer | Reload drawer | `GET /api/v1/customers/{customer}` | 200 | API chinh cua drawer. |
| 3 - Drawer | Reload rieng insight | `GET /api/v1/customers/{customer}/insights` | 200 | Dung khi chi can refresh khoi insight. |
| 4 - Add insight | Lay source select | `GET /api/v1/insight-sources` | 200 | Tra `data[]` gom `value`, `label`. |
| 4 - Add insight | Luu ghi nhan | `POST /api/v1/customers/{customer}/insights` | 201 | Tao insight, tags, timeline, update aggregate. |
| 4 - Add insight | Sua ghi nhan | `PUT /api/v1/insights/{insight}` | 200 | Cap nhat insight/tags/timeline. |
| 4 - Add insight | Xoa ghi nhan | `DELETE /api/v1/insights/{insight}` | 200 | Xoa insight, tags, timeline lien quan. |

Thu tu goi API khuyen nghi:

1. Vao trang: `GET /customers`.
2. Bam `Cau hinh Tier`: `GET /tgc-credit-config`, sau do `PUT /tgc-credit-config` neu luu.
3. Bam `Xem`: `GET /customers/{id}`.
4. Bam `Them ghi nhan moi`: `GET /insight-sources`, sau do `POST /customers/{id}/insights`.
5. Sau khi luu insight: goi lai `GET /customers/{id}` de refresh drawer; neu can bang ngoai nen goi lai `GET /customers`.

## Tong Quan Route

```http
GET    /api/v1/customers
POST   /api/v1/customers
GET    /api/v1/customers/{customer}
PUT    /api/v1/customers/{customer}
DELETE /api/v1/customers/{customer}
PUT    /api/v1/customers/{customer}/process-outcome

GET    /api/v1/tgc-credit-config
POST   /api/v1/tgc-credit-config
PUT    /api/v1/tgc-credit-config
POST   /api/v1/tgc-credit-config/recalculate

GET    /api/v1/insight-sources
GET    /api/v1/customers/{customer}/insights
POST   /api/v1/customers/{customer}/insights
PUT    /api/v1/insights/{insight}
DELETE /api/v1/insights/{insight}
```

## Man 1 - Danh Sach Khach Hang

### API Doc Du Lieu Bang

```http
GET /api/v1/customers?search=&tier=&relationship_stage=&touchpoint=&page=1&per_page=50
```

Query params:

| Query | Dung cho UI | Ghi chu |
| --- | --- | --- |
| `search` | O tim kiem `Tim kiem theo ten hoac so dien thoai...` | Tim theo `customers.name` hoac prefix `customers.phone`. |
| `tier` | Select `Tat ca Tier` | `silver`, `gold`, `platinum`, `diamond`. |
| `relationship_stage` | Select `Tat ca Tuong tac` | 1-6. |
| `touchpoint` | Select `Tat ca Diem cham` | Chap nhan 1-6 hoac key process/outcome: `confirmation`, `personalization`, `experience_check`, `nurturing`, `insight_update`, `chat_response`, `rebooking`, `positive_feedback`, `proactive_contact`, `return_usage`, `referral`. |
| `page` | Phan trang | Mac dinh Laravel paginator. |
| `per_page` | So dong moi trang | Mac dinh 50, toi da 100. |

Thu tu mac dinh cua bang: `credit` giam dan de khop man Figma, sau do `customers.id` giam dan neu trung diem.

Luu y response: moi item trong `data[]` cua API list dung cung customer resource voi `GET /api/v1/customers/{customer}`. Vi vay ngoai cac cot bang, list cung tra them cac field detail nhu `recentBookings`, `timeline`, `insightEntries`, `bookingPurpose`, `preferredVibe`, `mustHaves`, `concerns` de frontend co the mo/preview drawer ma khong can goi lai detail neu da co du lieu.

### Map Cot Bang

| Cot Figma | Field API | Nguon DB | Format |
| --- | --- | --- | --- |
| `STT` | Khong lay truc tiep tu DB | Frontend tinh tu `meta.current_page`, `meta.per_page` va index dong | Vi du: `(current_page - 1) * per_page + row_index + 1`. |
| `Khach hang` dong ten | `name` | `customers.name` | Text. |
| `Khach hang` dong phone | `phone` | `customers.phone` | Text. |
| `Tier` icon/label | `tier` | `customer_metrics.tier` | `silver` = Bac, `gold` = Vang, `platinum` = Bach kim, `diamond` = Kim cuong. |
| `Moi quan he` | `interactionStage` | `customer_metrics.relationship_stage` | 1 Nhan dien, 2 Ket noi, 3 Thau hieu, 4 Tin cay, 5 Gan bo, 6 Tri ky. |
| `Process - CSKH` icon check | `process.confirmationCount` | `COUNT(booking_cskh_actions.sent_confirmation = true)` | Number, source of truth la checklist booking that. |
| `Process - CSKH` icon message | `process.personalizationCount` | `COUNT(booking_cskh_actions.sent_menu_info = true)` | Number, source of truth la checklist booking that. |
| `Process - CSKH` icon bulb | `process.experienceCheckCount` | `COUNT(booking_cskh_actions.provided_recommendation = true)` | Number, source of truth la checklist booking that. |
| `Process - CSKH` icon gift | `process.nurturingCount` | `COUNT(booking_cskh_actions.set_expectation = true)` | Number, source of truth la checklist booking that. |
| `Process - CSKH` icon file | `process.insightUpdateCount` | `COUNT(customer_insights.id)` theo customer | Number, source of truth la danh sach insight that. |
| `Outcome - Khach hang` icon phone | `outcome.chatResponseCount` | `COUNT(booking_outcomes.customer_initiated_contact = true)` | Number, source of truth la outcome booking that. |
| `Outcome - Khach hang` icon repeat | `outcome.rebookingCount` | `COUNT(booking_outcomes.repeat_booking = true)` | Number, source of truth la outcome booking that. |
| `Outcome - Khach hang` icon thumbs up | `outcome.positiveFeedbackCount` | `COUNT(booking_outcomes.positive_feedback = true)` | Number, source of truth la outcome booking that. |
| `Outcome - Khach hang` icon chat | `outcome.proactiveContactCount` | `COUNT(booking_outcomes.recognized_as_assistant = true)` | Number, source of truth la outcome booking that. |
| `Outcome - Khach hang` icon star | `outcome.returnUsageCount` | `COUNT(booking_outcomes.became_advocate = true)` | Number, source of truth la outcome booking that. |
| `Outcome - Khach hang` icon user plus | `outcome.referralCount` | `COUNT(booking_outcomes.referred_others = true)` | Number, source of truth la outcome booking that. |
| `Credit` | `credit` | `customer_metrics.credit` | Number, hien xanh. |
| `AOV` | `averageBill` | `customer_metrics.average_bill` | Number VND. |
| `Tan suat` so | `frequency` | `customer_metrics.frequency` | Number/thang, giu lai cho logic cu. |
| `Tan suat` ngay hien thi | `frequencyAt` | `customer_metrics.frequency_at` | DB luu timestamp, response format `dd/mm/YYYY`. |
| `Lan dat cuoi` | `lastOrder` | `customer_metrics.last_order_at` | DB luu timestamp, response format `dd/mm/YYYY`. |
| Nut `Xem` | `id` | Route binding | Goi `GET /api/v1/customers/{id}`. |

### Response Mau Cho 1 Dong

```json
{
  "id": 1,
  "name": "Nguyen Van An",
  "phone": "0912345678",
  "tier": "diamond",
  "interactionStage": 6,
  "process": {
    "confirmationCount": 3,
    "lastConfirmation": "25/03/2026 14:30",
    "personalizationCount": 3,
    "lastPersonalization": "25/03/2026 14:35",
    "experienceCheckCount": 2,
    "lastExperienceCheck": "26/03/2026 10:15",
    "nurturingCount": 3,
    "lastNurturing": "27/03/2026 09:00",
    "insightUpdateCount": 2,
    "lastInsightUpdate": "26/03/2026 11:00"
  },
  "outcome": {
    "chatResponseCount": 3,
    "lastChatResponse": "25/03/2026 15:20",
    "rebookingCount": 2,
    "lastRebooking": "25/03/2026 00:00",
    "positiveFeedbackCount": 3,
    "lastPositiveFeedback": "26/03/2026 10:30",
    "proactiveContactCount": 3,
    "lastProactiveContact": "20/03/2026 16:45",
    "returnUsageCount": 3,
    "lastReturnUsage": "25/03/2026 00:00",
    "referralCount": 3,
    "lastReferral": "15/03/2026 00:00"
  },
  "credit": 4850,
  "averageBill": 2500000,
  "frequency": 4,
  "frequencyAt": "25/03/2026",
  "lastOrder": "25/03/2026",
  "recentBookings": [],
  "timeline": [],
  "insightEntries": []
}
```

### CRUD Khach Hang

Dung khi frontend can them/sua/xoa khach hang trong man quan ly:

```http
POST   /api/v1/customers
GET    /api/v1/customers/{customer}
PUT    /api/v1/customers/{customer}
DELETE /api/v1/customers/{customer}
```

Payload tao/sua:

```json
{
  "name": "Nguyen Van An",
  "phone": "0912345678",
  "email": "an@example.com",
  "status": "active",
  "frequency": 2,
  "profile": {
    "birthday": "1988-04-12",
    "gender": "male",
    "occupation": "Founder",
    "company": "An Dining Group",
    "area": "Quan 1",
    "behavior_group": "vip_private_room",
    "device": "iphone",
    "timePreference": "Buoi toi",
    "venueTypes": ["fine_dining", "japanese"],
    "groupSize": "4 nguoi",
    "advanceBooking": "5 ngay"
  },
  "preference_tags": {
    "preferred_vibe": ["quiet", "private"],
    "favorite_food": ["steak", "wine"],
    "must_have": ["VIP room"],
    "pain_point": ["waiting too long"],
    "booking_for": ["partners"]
  }
}
```

`frequency`, `frequencyAt` va `lastOrder` la field top-level cua payload tao/sua khach hang. Backend luu vao `customer_metrics.frequency`, `customer_metrics.frequency_at` va `customer_metrics.last_order_at`. Khi tao moi neu khong gui `frequencyAt` va `lastOrder`, DB tu gan `CURRENT_TIMESTAMP`; khi sua co the gui gia tri moi de cap nhat.

Trong `profile`, frontend co the gui camelCase theo response hoac snake_case theo DB cho cac field phan tich. Backend se normalize ve snake_case:

| Field payload khuyen dung | DB | Response | Dung o man |
| --- | --- | --- | --- |
| `profile.timePreference` | `customer_profiles.time_preference` | `timePreference` | Man 3 - Hanh vi dat cho/Khung gio. |
| `profile.venueTypes[]` | `customer_profiles.venue_types` | `venueTypes[]` | Man 3 - Hanh vi dat cho/Loai hinh. |
| `profile.groupSize` | `customer_profiles.group_size` | `groupSize` | Man 3 - So nguoi. |
| `profile.advanceBooking` | `customer_profiles.advance_booking` | `advanceBooking` | Man 3 - Dat truoc. |

Neu cac cot profile nay chua co du lieu, API list/detail se fallback tinh tu booking hop le de giu tuong thich voi du lieu seed.

### Cap Nhat Cot Process - CSKH Va Outcome - Khach Hang

Dung khi frontend can sua truc tiep cac so dem icon tren man 1. Luu y: cac count Process/Outcome hien duoc backend sync lai theo booking checklist that; neu payload gui count khac voi booking detail thi response va DB van uu tien count that.

```http
PUT /api/v1/customers/{customer}/process-outcome
```

Payload co the gui day du hoac gui mot phan field can sua:

```json
{
  "process": {
    "confirmationCount": 28,
    "personalizationCount": 24,
    "experienceCheckCount": 22,
    "nurturingCount": 18,
    "lastInsightUpdate": "2026-03-29 10:00:00"
  },
  "outcome": {
    "chatResponseCount": 26,
    "rebookingCount": 28,
    "positiveFeedbackCount": 25,
    "proactiveContactCount": 12,
    "returnUsageCount": 27,
    "referralCount": 8,
    "lastReferral": "2026-03-29 11:00:00"
  }
}
```

Response tra lai customer resource, frontend lay lai `data.process.*Count` va `data.outcome.*Count` de refresh hai cot trong bang.

Luu y: cac count khong lay so nhap tay lam source of truth. Backend luon tra ve so dem that tu `booking_cskh_actions`, `booking_outcomes` va `customer_insights`; neu payload co gui count khac, backend se sync lai theo du lieu chi tiet that de tranh lech voi drawer.

## Man 2 - Modal Cau Hinh TGC Credit

### API Doc Cau Hinh

```http
GET /api/v1/tgc-credit-config
```

### API Luu Cau Hinh

```http
POST /api/v1/tgc-credit-config
PUT  /api/v1/tgc-credit-config
```

`POST` va `PUT` cung tao mot config active moi, dong thoi deactivate config cu.

### Map Field Form

| Label Figma | Field API | Nguon DB |
| --- | --- | --- |
| `Don gia trung binh (He so)` | `averageBillWeight` | `tier_configs.average_bill_weight` |
| `So lan dat (He so)` | `orderCountWeight` | `tier_configs.order_count_weight` |
| `Vong doi (He so)` | `lifetimeWeight` | `tier_configs.lifetime_weight` |
| `Lan dat gan nhat (He so)` | `recencyWeight` | `tier_configs.recency_weight` |
| `Bac (Nguong toi thieu)` | `silverThreshold` | `tier_configs.silver_threshold` |
| `Vang (Nguong toi thieu)` | `goldThreshold` | `tier_configs.gold_threshold` |
| `Bach kim (Nguong toi thieu)` | `platinumThreshold` | `tier_configs.platinum_threshold` |
| `Kim cuong (Nguong toi thieu)` | `diamondThreshold` | `tier_configs.diamond_threshold` |

Payload:

```json
{
  "averageBillWeight": 0.001,
  "orderCountWeight": 50,
  "lifetimeWeight": 100,
  "recencyWeight": 20,
  "silverThreshold": 500,
  "goldThreshold": 1500,
  "platinumThreshold": 3000,
  "diamondThreshold": 4500
}
```

Tinh lai diem:

```http
POST /api/v1/tgc-credit-config/recalculate
```

Response:

```json
{
  "message": "Da tinh lai TGC Credit.",
  "updated": 0
}
```

## Man 3 - Drawer Ho So Khach Hang

### API Mo Drawer

```http
GET /api/v1/customers/{customer}
```

Nut `Xem` trong man danh sach truyen `id` vao route nay.

### Khoi `Thong Tin Co Ban & Suc Chi Tieu`

| UI | Field API | Ghi chu |
| --- | --- | --- |
| Ten khach | `name` | `customers.name`. |
| Phone | `phone` | `customers.phone`. |
| Tuoi/gioi tinh | `birthday`, `gender` | Frontend co the tinh tuoi tu `birthday`. |
| Ngay sinh | `birthday` | `dd/mm/YYYY`. |
| Nghe nghiep | `occupation` | `customer_profiles.occupation`. |
| Cong ty | `company` | `customer_profiles.company`. |
| Khu vuc | `area` | `customer_profiles.area`. |
| Hang khach hang | `tier` | Render badge tier. |
| Diem Credit | `credit` | Hien `TGC`. |
| Bill TB | `averageBill` | VND. |
| Tan suat so | `frequency` | Lan/thang, giu lai cho logic cu. |
| Tan suat ngay hien thi | `frequencyAt` | `dd/mm/YYYY`. |
| Tong don | `orderCount` | Booking count aggregate. |
| Lan dat cuoi | `lastOrder` | `dd/mm/YYYY`. |
| Huy | `cancelRate` | Percent. |
| Quay lai | `returnRate` | Percent. |
| Gioi thieu | `referralCount` | Number. |

### Khoi `Thong Tin He Thong Phan Tich`

| UI | Field API | Nguon |
| --- | --- | --- |
| Hanh vi dat cho - khung gio | `timePreference` | Uu tien `customer_profiles.time_preference`, fallback aggregate tu booking. |
| Hanh vi dat cho - loai hinh | `venueTypes` | Uu tien `customer_profiles.venue_types`, fallback aggregate tu booking. |
| So nguoi | `groupSize` | Uu tien `customer_profiles.group_size`, fallback aggregate tu booking. |
| Thiet bi | `device` | `customer_profiles.device`. |
| Dat truoc | `advanceBooking` | Uu tien `customer_profiles.advance_booking`, fallback aggregate tu booking. |
| Muc dich | `bookingPurpose` | `customer_preference_tags.booking_for`. |
| Phong cach yeu thich | `preferredVibe` | `customer_preference_tags.preferred_vibe`. |
| Mon an yeu thich | `favoriteDish` va `favoriteFoods` | `customer_preference_tags.favorite_food`. |
| Diem ban yeu thich | `favoriteRestaurant` | Booking moi nhat co venue. |
| Yeu cau | `requirements` | `customer_preference_tags.must_have`. |
| Phan nhom tu dong | `behaviorGroup` | `customer_profiles.behavior_group`. |
| Dat cho | `bookingFor` | Gia tri dau tien trong `booking_for`. |
| Must-have | `mustHaves` | `customer_preference_tags.must_have`. |
| Pain points | `concerns` | `customer_preference_tags.pain_point`. |

### Khoi `Ho So Hieu Khach Hang`

Dung field:

```json
{
  "insightEntries": [
    {
      "id": "1",
      "timestamp": "26/03/2026 10:30",
      "recordedBy": "Thu Ha",
      "recordedByInitials": "TH",
      "source": "experience_feedback",
      "relationshipLevels": [6],
      "insights": {
        "personality": ["quyet doan"],
        "interests": ["wine"],
        "delighters": ["phuc vu nhanh"],
        "concerns": ["tieng on"],
        "remember": ["luon dat VIP room"]
      }
    }
  ]
}
```

Map UI:

- Vong tron level 1-6 dung `relationshipLevels`.
- Nut initials tren timeline dung `recordedByInitials`.
- Ngay gio duoi initials dung `timestamp`.
- Popup chi tiet insight dung object `insights`.

### Khoi `Lich Su Booking & Chu Ky Quan He`

Dung field `recentBookings`.

| Cot UI | Field API |
| --- | --- |
| Ngay | `recentBookings[].date` |
| Diem ban | `recentBookings[].venue` |
| Loai | `recentBookings[].type` |
| Nguoi | `recentBookings[].guests` |
| Gia tri | `recentBookings[].amount` |
| Note | `recentBookings[].notes` |
| Yeu cau khach hang | `recentBookings[].customerRequest` |
| Luu y tu van | `recentBookings[].consultantAdvice` |
| Note lam viec | `recentBookings[].workingNote` |
| Process checklist | `recentBookings[].cskh` |
| Outcome checklist | `recentBookings[].outcome` |

## Man 4 - Modal Them Ghi Nhan Moi

### API Lay Nguon Select

```http
GET /api/v1/insight-sources
```

Response:

```json
{
  "data": [
    { "value": "booking", "label": "Khi khach dat cho" },
    { "value": "experience_feedback", "label": "Khi hoi trai nghiem" },
    { "value": "periodic_checkin", "label": "Khi hoi tham dinh ky" },
    { "value": "life_observation", "label": "Quan sat doi song" }
  ]
}
```

### API Tao Ghi Nhan

```http
POST /api/v1/customers/{customer}/insights
```

Map field form:

| Field UI | Field API |
| --- | --- |
| `Ban tong hop duoc tu` | `source` |
| `Ban thay khach hang la nguoi nhu nao?` | `tags.personality[]` |
| `Chu de yeu thich cua khach la ve gi?` | `tags.interests[]` |
| `Dieu gi lam khach thay thoai mai, hai long, tich cuc?` | `tags.delighters[]` |
| `Dieu gi lam khach chua hai long hay kho chiu?` | `tags.concerns[]` |
| `Neu gap lai khach, dieu gi phai nho dau tien?` | `tags.remember[]` |

Payload:

```json
{
  "source": "experience_feedback",
  "relationshipStage": 5,
  "tags": {
    "personality": ["than thien", "marketer"],
    "interests": ["du lich", "cafe"],
    "delighters": ["phuc vu nhanh"],
    "concerns": ["cho lau"],
    "remember": ["luon dat VIP room"]
  }
}
```

### API Sua/Xoa Ghi Nhan

```http
GET    /api/v1/customers/{customer}/insights
PUT    /api/v1/insights/{insight}
DELETE /api/v1/insights/{insight}
```

Sau khi tao/sua/xoa, frontend nen goi lai:

```http
GET /api/v1/customers/{customer}
```

de refresh drawer va bang list neu can.

## Quy Uoc Response

- Response danh sach Laravel Resource Collection co `data`, `links`, `meta`.
- Response item co root `data`.
- Ten field public dung camelCase de khop Figma Make.
- Date hien thi trong UI dung `dd/mm/YYYY` hoac `dd/mm/YYYY HH:mm`.
- Money tra number, frontend format VND.
- Khong co auth header/token trong scope hien tai.

## Checklist Test API Theo 4 Man

Test tu dong nam tai:

```text
tests/Feature/CskhFigmaApiTest.php
```

Chay test rieng 4 man:

```bash
php artisan test --filter=CskhFigmaApiTest
```

Coverage hien tai:

| Test | Man | API duoc test | Kiem tra chinh |
| --- | --- | --- | --- |
| `test_screen_1_customer_list_filters_and_customer_crud` | 1 | `GET /customers`, `POST /customers`, `PUT /customers/{id}`, `DELETE /customers/{id}` | Search/filter, cot bang, process/outcome, tao/sua/xoa khach. |
| `test_screen_2_tgc_credit_config_modal_apis` | 2 | `GET /tgc-credit-config`, `POST /tgc-credit-config`, `PUT /tgc-credit-config`, `POST /tgc-credit-config/recalculate` | Field config, threshold, active config, status code. |
| `test_screen_3_customer_profile_drawer_apis` | 3 | `GET /customers/{id}`, `GET /customers/{id}/insights` | Field drawer, insightEntries, timeline/recentBookings key, khong co `profile360`, khong co `potentialServices`. |
| `test_screen_4_add_insight_modal_crud_apis` | 4 | `GET /insight-sources`, `POST /customers/{id}/insights`, `PUT /insights/{id}`, `DELETE /insights/{id}` | Source select, tao/sua/xoa tags, aggregate process, message delete. |

Dieu kien chay test tren may hien tai:

- Project dang dung MySQL trong `.env`: `DB_CONNECTION=mysql`, `DB_DATABASE=datn-cskh`.
- PHP hien tai khong co `pdo_sqlite`, nen khong chay sqlite in-memory duoc.
- Test dung `DatabaseTransactions`, du lieu fixture duoc rollback sau moi test.
