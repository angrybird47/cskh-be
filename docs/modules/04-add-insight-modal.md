# Module 4 - Modal Them Ghi Nhan Insight

## Muc Tieu

Modal nay cho CSKH ghi lai insight sau mot lan tuong tac voi khach. UI gom select nguon thong tin va 5 nhom tag: tinh cach, so thich/chu de, dieu lam hai long, dieu chua hai long, dieu can nho.

## API Su Dung

```http
GET    /api/v1/insight-sources
GET    /api/v1/customers/{customer}/insights
POST   /api/v1/customers/{customer}/insights
PUT    /api/v1/insights/{insight}
DELETE /api/v1/insights/{insight}
GET    /api/v1/customers/{customer}
```

## Luong Chinh

1. Khi mo modal, frontend goi `GET /api/v1/insight-sources` de lay option select.
2. Nguoi dung chon source va nhap tag trong 5 nhom.
3. Khi bam `Luu ghi nhan`, frontend goi `POST /api/v1/customers/{customer}/insights`.
4. Backend tao insight, tao insight tags, cap nhat metric/process, ghi timeline.
5. Frontend dong modal va goi lai `GET /api/v1/customers/{customer}` de refresh drawer.
6. Neu co sua/xoa insight, frontend dung `PUT /api/v1/insights/{insight}` hoac `DELETE /api/v1/insights/{insight}`.

## Mapping Form

| UI | Field API | Tag type DB |
| --- | --- | --- |
| Ban tong hop duoc tu | `source` | `customer_insights.source` |
| Ban thay khach hang la nguoi nhu nao? | `tags.personality[]` | `personality` |
| Chu de yeu thich cua khach la ve gi? | `tags.interests[]` | `interest` |
| Dieu gi lam khach thay thoai mai, hai long, tich cuc? | `tags.delighters[]` | `delighter` |
| Dieu gi lam khach chua hai long hay kho chiu? | `tags.concerns[]` | `concern` |
| Neu gap lai khach, dieu gi phai nho dau tien? | `tags.remember[]` | `remember` |

## Payload Chuan

```json
{
  "source": "experience_feedback",
  "relationshipStage": 5,
  "tags": {
    "personality": ["than thien"],
    "interests": ["cafe"],
    "delighters": ["phuc vu nhanh"],
    "concerns": ["cho lau"],
    "remember": ["luon dat VIP room"]
  }
}
```

## Side Effects

Khi tao insight moi:

- Tang `customer_metrics.interaction_count`.
- Cap nhat `customer_metrics.relationship_stage` len level cao hon neu payload cao hon.
- Sync `customer_process_trackings.insight_update_count` bang `COUNT(customer_insights.id)` cua khach.
- Cap nhat `customer_process_trackings.last_insight_update_at` theo `MAX(customer_insights.recorded_at)`.
- Tao record `customer_timelines` type `insight`.

Khi sua insight:

- Cap nhat source, recorded time, relationship stage, tags.
- Cap nhat timeline tuong ung.

Khi xoa insight:

- Xoa tags.
- Xoa timeline tuong ung.
- Xoa insight.

## Lien Quan Module Khac

- Module 3 mo modal nay tu drawer.
- Module 3 can reload sau khi luu/xoa.
- Module 1 co the reload neu can cap nhat process count hoac relationship stage.

## Test Can Co

- `GET /insight-sources` tra du option.
- `POST /customers/{id}/insights` tao insight va tags.
- `GET /customers/{id}/insights` tra insight vua tao.
- `PUT /insights/{id}` sua tags/source.
- `DELETE /insights/{id}` xoa insight va tags.
