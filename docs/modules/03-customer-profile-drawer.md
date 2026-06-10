# Module 3 - Drawer Ho So Khach Hang

## Muc Tieu

Drawer nay hien ho so chi tiet cua mot khach hang khi bam `Xem` tu man danh sach. Drawer gom thong tin co ban, suc chi tieu, thong tin he thong phan tich, ho so hieu khach hang, timeline insight, va lich su booking gan day.

## API Su Dung

```http
GET /api/v1/customers/{customer}
GET /api/v1/customers/{customer}/insights
```

`GET /api/v1/customers/{customer}` la API chinh cho drawer. API insights rieng dung khi can reload rieng khoi insight ma khong reload toan drawer.

## Luong Chinh

1. Module 1 truyen `id` khach hang khi bam `Xem`.
2. Frontend goi `GET /api/v1/customers/{id}`.
3. Backend load profile, metric, process, outcome, bookings, timeline, insights.
4. Drawer render cac khoi theo response.
5. Khi bam `Them ghi nhan moi`, mo module 4.
6. Sau khi module 4 tao/sua/xoa insight, frontend goi lai API drawer de refresh.

## Khoi Thong Tin Co Ban & Suc Chi Tieu

| UI | Field API |
| --- | --- |
| Ten | `name` |
| Phone | `phone` |
| Tuoi/gioi tinh | `birthday`, `gender` |
| Ngay sinh | `birthday` |
| Nghe nghiep | `occupation` |
| Cong ty | `company` |
| Khu vuc | `area` |
| Hang khach hang | `tier` |
| Diem Credit | `credit` |
| Bill TB | `averageBill` |
| Tan suat | `frequency` |
| Tong don | `orderCount` |
| Lan dat cuoi | `lastOrder` |
| Huy | `cancelRate` |
| Quay lai | `returnRate` |
| Gioi thieu | `referralCount` |

## Khoi Thong Tin He Thong Phan Tich

| UI | Field API | Ghi chu |
| --- | --- | --- |
| Khung gio | `timePreference` | Uu tien `customer_profiles.time_preference`, fallback aggregate tu booking. |
| Loai hinh | `venueTypes` | Uu tien `customer_profiles.venue_types`, fallback aggregate tu booking. |
| So nguoi | `groupSize` | Uu tien `customer_profiles.group_size`, fallback aggregate tu booking. |
| Thiet bi | `device` | Tu customer profile. |
| Dat truoc | `advanceBooking` | Uu tien `customer_profiles.advance_booking`, fallback aggregate tu booking. |
| Muc dich | `bookingPurpose` | Tu preference tags `booking_for`. |
| Phong cach yeu thich | `preferredVibe` | Tu preference tags `preferred_vibe`. |
| Mon an yeu thich | `favoriteDish`, `favoriteFoods` | Tu preference tags `favorite_food`. |
| Diem ban yeu thich | `favoriteRestaurant` | Lay tu booking gan nhat co venue. |
| Yeu cau | `requirements` | Tu preference tags `must_have`. |
| Phan nhom tu dong | `behaviorGroup` | Tu customer profile. |
| Dat cho | `bookingFor` | Gia tri dau tien cua `booking_for`. |
| Must-have | `mustHaves` | Tu preference tags `must_have`. |
| Pain points | `concerns` | Tu preference tags `pain_point`. |

## Khoi Ho So Hieu Khach Hang

Dung `insightEntries`.

- Timeline level dung `insightEntries[].relationshipLevels`.
- Initials dung `insightEntries[].recordedByInitials`.
- Thoi gian dung `insightEntries[].timestamp`.
- Tags chi tiet dung `insightEntries[].insights`.

## Khoi Lich Su Booking

Dung `recentBookings`. Module hien tai chi doc booking de render drawer, khong co booking CRUD vi Figma khong co man tao/sua booking.

## Lien Quan Module Khac

- Module 1 mo drawer bang id.
- Module 2 anh huong cac field `tier`, `credit`.
- Module 4 tao/sua/xoa insight, lam thay doi `insightEntries`, `timeline`, `process.insightUpdateCount`, `interactionStage`. `process.insightUpdateCount` luon bang so item trong danh sach insight that.

## Test Can Co

- `GET /customers/{id}` tra du field cho drawer.
- Response co `recentBookings`, `timeline`, `insightEntries`.
- `GET /customers/{id}/insights` tra list insight rieng.
- Khong tra field legacy `profile360` hay `potentialServices`.
