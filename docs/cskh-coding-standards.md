# CSKH Coding Standards

Ngay cap nhat: 2026-05-21

Pham vi: backend Laravel cho 4 man Figma trong `docs/cskh-figma-api-map.md`. Khong co auth trong scope hien tai.

## Nguyen Tac

- Controller mong: chi nhan Form Request, goi Service, tra Resource.
- Logic ghi DB nam trong Service.
- Endpoint ghi du lieu bat buoc dung Form Request.
- Response public bat buoc qua API Resource.
- Route nghiep vu nam trong `/api/v1`.
- Route static dat truoc route dynamic.
- Khong tra Eloquent model raw.
- Public response dung camelCase de khop Figma Make.
- DB khong tao foreign key constraint; service/request van validate ID tham chieu khi can.
- Khong them API ngoai 4 man neu chua co yeu cau Figma moi.

## Cau Truc Hien Tai

```text
app/
  Http/
    Controllers/Api/
      CustomerController.php
      InsightController.php
      TierConfigController.php
    Requests/
      Customer/
      Insight/
      TierConfig/
    Resources/
      CskhCustomerResource.php
      CskhInsightResource.php
      TierConfigResource.php
  Services/
    CustomerProfileService.php
    CustomerQueryService.php
    InsightService.php
    TierService.php
  Support/
    ApiResponse.php
    Constants/
```

## Route Scope

Chi cac route nay thuoc scope chinh:

```http
GET    /api/v1/customers
POST   /api/v1/customers
GET    /api/v1/customers/{customer}
PUT    /api/v1/customers/{customer}
DELETE /api/v1/customers/{customer}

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

Khong them lai auth endpoints, legacy profile endpoints, dashboard, booking CRUD, service potential CRUD neu Figma chua co man tuong ung.

## Controller

Controller duoc phep:

- Nhan request da validate.
- Goi service.
- Tra resource hoac `ApiResponse`.

Controller khong duoc:

- Viet transaction.
- Sync tags truc tiep.
- Tinh metric/tier.
- Query phuc tap.

## Service

Service chiu trach nhiem:

- Transaction khi ghi nhieu bang.
- Sync tag.
- Cap nhat aggregate process/outcome/metric.
- Tao timeline noi bo khi tao insight.
- Deactivate config cu khi luu TGC config moi.

## Request

- Normalize input camelCase/snake_case khi can.
- Validate enum bang constant.
- Validate array tag va max length.
- Endpoint ghi phai co validation cho happy path va bad payload quan trong.

## Resource

- Response field public dung camelCase.
- Date hien thi dung `dd/mm/YYYY` hoac `dd/mm/YYYY HH:mm`.
- Money tra number, frontend format VND.
- Chi include relation khi da eager load.

## Query

- List customer phai paginate.
- `per_page` mac dinh 50, toi da 100.
- Eager load relation dung cho bang list de tranh N+1.
- Filter dung cot indexed: phone, tier, relationship stage, profile area/device, tags.
- Khong tinh aggregate tu booking tren moi request list; doc tu aggregate tables.

## Test Va Verify

Khi moi truong DB hoat dong, chay:

```bash
php artisan test
```

Neu DB local khong san sang, toi thieu phai chay:

```bash
php -l <file>
php artisan route:list --path=api/v1
php artisan optimize:clear
```

Neu khong chay duoc test do moi truong, phai ghi ro ly do khi bao ket qua.

## Checklist Truoc Khi Xong

- Route list chi co route 4 man.
- Docs API map da cap nhat neu them/sua field.
- Controller khong chua business logic.
- Request/Service/Resource dung dung vai tro.
- Khong con docs/code app-specific ve auth, dashboard, booking CRUD, service potential CRUD, legacy profile endpoint.
