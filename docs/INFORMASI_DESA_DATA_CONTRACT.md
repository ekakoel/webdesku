# Informasi Desa — Data Contract Phase 0

Status: **Phase 0 data-contract audit complete. No schema or production-code change is authorized by this document.**

This document records the current public-data contract for `GET /infografis`. It is an audit baseline, not a schema-change approval.

## Current Data Flow

```text
GET /infografis
  -> identifyVillage + module:infographics
  -> HomeController::infografis()
  -> published Eloquent queries scoped by village_id
  -> resources/views/web/infographics/index.blade.php
```

Every public query below applies `is_published = true` when that column exists and applies `village_id = currentVillage.id` when a village is available. The route accepts `geografi`, `kependudukan`, `infrastruktur`, `ekonomi`, `pemerintahan`, `kesehatan`, `sdgs`, and `aset`; legacy `penduduk` normalizes to `kependudukan`, while `lainnya` and unknown values safely fall back to it.

## Public UI Mapping

| UI section | Controller variable | Source table | Status | Audit note |
|---|---|---|---|---|
| Asset filter, cards, and map | `assets`, `assetMapItems`, `typeOptions` | `village_assets` | EXISTING | Type and keyword filter; cards paginate six rows, map independently takes up to 400 coordinate rows. |
| Asset map legend | `typeOptions`, client-side `assetMapItems` | `village_assets` | CALCULATED | JavaScript counts loaded map points; initial `0` is a UI placeholder, not a persisted statistic. |
| Population year selector | `populationYears`, `selectedPopulationYear` | `village_populations` + `village_population_stats` | EXISTING/CALCULATED | Available years merge published rows from both sources; the selected year scopes both summary and category statistics. |
| Population KPIs and history | `latestPopulation`, `populationVisibleRows`, `populations` | `village_populations` | EXISTING/CALCULATED | Total is `male + female`; the selected year changes the displayed snapshot and history. |
| Growth, sex share, household average | Blade-local variables | `village_populations` | CALCULATED | The formulas are correct for available rows but belong in the future service payload, not Blade. |
| Population category panels/charts | `populationStatsByCategory` | `village_population_stats` | EXISTING | Published rows for the displayed snapshot year, limited to agama, pendidikan, pekerjaan, and umur; no gender or hamlet dimension. |
| Other infographic cards | `otherInfographics` | `village_infographic_items` | EXISTING | All published categories are mixed together; there is no category/year filter in the current tab. |
| APBDes data supplied but not rendered | `apbdesItems`, `apbdesSummary`, `apbdesYears`, `selectedYear` | `village_apbdes_items` | UNUSED | Queried by the controller although this Blade currently has no APBDes section. |
| Governance metadata supplied but not rendered | `infographicGovernanceMeta` | multiple tables | UNUSED | Contains source labels and latest update calculation but has no current Blade consumer. |

## Data Inventory

| Domain | Indicator | Source table | Existing fields | Status | Action |
|---|---|---|---|---|---|
| Geografi & Iklim | Luas wilayah desa | `villages` | `area_km2` | EXISTING | Konfigurasi luas wilayah saat ini dalam Km²; primary source untuk ringkasan current, bukan seri historis. |
| Geografi & Iklim | Penggunaan lahan | `village_land_use_areas` | `fiscal_year`, `label`, `area_value`, `unit`, publish fields | EXISTING | Rincian per desa dan tahun fiskal; total hanya boleh dihitung bila seluruh baris memakai unit sama dan cakupan datanya lengkap. |
| Geografi & Iklim | Jumlah Dusun/Banjar | `village_hamlets` | `is_active` | CALCULATED | `COUNT` Banjar aktif milik desa saat ini; current master, bukan statistik tahunan. |
| Geografi & Iklim | Koordinat lokasi | `villages` | `latitude`, `longitude` | EXISTING | Koordinat konfigurasi desa saat ini untuk konteks peta. |
| Geografi & Iklim | Batas geometris | `villages` | `boundary_geojson` | EXISTING/OPTIONAL | GeoJSON batas wilayah terstruktur bila diisi; tidak menggantikan batas kardinal. |
| Geografi & Iklim | Batas utara/selatan/timur/barat | none | — | INSUFFICIENT | Tidak ada kolom terstruktur; teks deskripsi tidak boleh diperlakukan sebagai source terstruktur. |
| Geografi & Iklim | Elevasi/ketinggian | `village_infographic_items` | `category`, `year`, `title`, `value`, `unit`, `source`, `notes` | EXISTING FLEXIBLE | Valid untuk satu indikator agregat seperti Mdpl; bukan hierarki/topografi kompleks. |
| Geografi & Iklim | Suhu, curah hujan, kelembapan | `village_infographic_items` | `category=geografi_iklim`, `year`, `value`, `unit`, `source`, `notes` | EXISTING FLEXIBLE | Valid untuk indikator scalar agregat; `year` terisi berarti tahunan, `year` null berarti current/general. |
| Geografi & Iklim | Musim/kondisi iklim lain | `village_infographic_items` | `category`, `year`, scalar value/description, metadata | OPTIONAL | Gunakan hanya untuk satu kondisi ringkas dengan sumber jelas; seri waktu atau hierarki iklim memerlukan source baru. |
| Kependudukan | Total, male, female, households | `village_populations` | `year`, `male`, `female`, `households` | EXISTING/CALCULATED | Total must remain `male + female`. |
| Kependudukan | Sex ratio | `village_populations` | `male`, `female` | CALCULATED | Calculate `male / female * 100`; represent zero denominator as unavailable, not synthetic zero. |
| Kependudukan | Age, religion, education, occupation, marital status | `village_population_stats` | `year`, `category`, `label`, `value`, `unit` | EXISTING | Reuse only for one-dimensional aggregates. |
| Kependudukan | Hamlet master | `village_hamlets` | `name`, `normalized_name`, `is_active` | EXISTING | Use as relational master; do not duplicate hamlet names. |
| Kependudukan | Hamlet by gender | `village_population_demographics` | `year`, `dimension`, `village_hamlet_id`, `gender`, `value` | EXISTING/PUBLIC | Published rows for the resolved population snapshot year; display name comes from `village_hamlets`. |
| Kependudukan | Citizenship by gender | `village_population_demographics` | `year`, `dimension`, `segment_key`, `segment_label`, `gender`, `value` | EXISTING/PUBLIC | Published rows for the resolved snapshot year; public display uses `segment_label`, not the normalized key. |
| Kependudukan | Household head by gender | `village_population_stats` | `category=kepala_keluarga_gender`, `label`, `value` | EXISTING/PUBLIC | Whole-village source for the resolved snapshot year; do not use welfare records. |
| Kependudukan | Ethnicity by gender | `village_population_demographics` | `year`, `dimension`, `segment_key`, `segment_label`, `gender`, `value` | EXISTING/PUBLIC | Dynamic published aggregate segments for the resolved snapshot year. |
| Infrastruktur | Education and health facilities | `village_assets` | `type`, `subcategory`, location fields | EXISTING/PARTIAL | Count published assets by controlled type/subcategory; historical series is not supported. |
| Infrastruktur | Worship facilities | `village_assets` | generic type/subcategory | INSUFFICIENT | No explicit controlled type; audit categories before adding a source. |
| Ekonomi | Markets and UMKM locations | `village_assets` | `type`, `subcategory` | EXISTING/PARTIAL | Current asset register only. |
| Ekonomi | Simple aggregate indicators | `village_infographic_items` | `category`, `year`, `title`, `value`, metadata | EXISTING/PARTIAL | Suitable only for controlled aggregate indicators, not a complex recipient registry. |
| Ekonomi | JPS recipients and cooperatives by type | none | — | NEW SOURCE REQUIRED | Require a domain contract and aggregate-only public data. |
| Pemerintahan Desa | Official count and positions | `village_officials` | `position`, `unit`, publication | CALCULATED | Count published officials; do not store a manual total. |
| Pemerintahan Desa | APBDes detail and summary | `village_apbdes_items` | `fiscal_year`, `type`, `amount` | EXISTING/CALCULATED | Reuse current summary calculation. |
| Pemerintahan Desa | APBDes documents | `village_apbdes_documents` | `fiscal_year`, document fields | EXISTING | Reuse published document registry. |
| Pemerintahan Desa | Legal-product count | `announcements` | `type=peraturan`, `published_at` | CALCULATED | Count only published regulations and filter by its semantic publication year when required. |
| Kesehatan | Health facilities | `village_assets` | `type=kesehatan` | EXISTING/PARTIAL | Facility count is not disease prevalence. |
| Kesehatan | Disease counts by type | `village_infographic_items` | `category=kesehatan_penyakit`, `year`, `title`, `value`, `unit`, `source`, `notes` | EXISTING FLEXIBLE | One published aggregate row per disease type and year; no personal/patient records are stored. |
| SDGs Desa | Entered/imported overall score and 18 goal scores | `village_sdgs_scores` + `village_sdgs_goal_scores` | annual snapshot, source text, controlled goal number | EXISTING STRUCTURED SOURCE | Dedicated schema enforces stable Goal 1–18 identity and per-goal uniqueness, but does not yet prove official origin or reproduce an official calculation. |
| Aset Desa | Asset register, map, and types | `village_assets` | all asset fields | EXISTING | Current primary public source. |

## Public Infographics Service Boundary

`VillageInformationService::build(?Village $village, array $filters): array` is the single orchestration boundary for the public **Data Desa > Infografis** page. It resolves the active tab, publication scope, village scope, domain-specific year semantics, availability states, and the existing Blade payload keys for the eight information domains.

It does not replace `StatisticsService::report()`, which remains the shared calculation/data boundary for the separate public Statistics page and its PDF/Excel outputs. `VillageInformationService::buildReportData()` is the corresponding canonical payload boundary for the complete Infographics report. It reuses the service's domain builders and is the only report-data query boundary.

`InfographicsReportBuilder` transforms that prepared payload into one presentation structure consumed by both the complete PDF and the real multi-sheet `.xlsx` workbook. `InfographicsXlsxExporter` only writes that structure with PhpSpreadsheet; it does not query, aggregate, calculate formulas, or store chart/export-only values. User-controlled strings beginning with `=`, `+`, `-`, or `@` are written as explicit text so they cannot become spreadsheet formulas; factual numeric values remain numeric. The reference workbook defines layout only; Webdesku's published, current-village records remain the sole factual source. The legacy HTML `.xls` implementation is retired.

The current Infographics payload is presentation-ready for the public page:

```text
infographics
  tab, tabs, filters
  geography, population, infrastructure, economy
  government, health, sdgs, assets
  governance metadata
```

All values expose availability separately from numeric value where absence is possible. `0` is a factual value only when a published record supplies it. The service does not add public exposure of household-level welfare data, welfare-record identifiers, or internal notes beyond the established Infographics contract.

## Multidimensional Population Decision

| Option | Assessment | Decision |
|---|---|---|
| Extend `village_population_stats` with nullable `hamlet_id` and `gender` | Would blur its established one-dimensional contract and make validation/uniqueness ambiguous for several unrelated dimensions. | Do not adopt without an approved complete contract. |
| New structured population-breakdown table | Supports FK to `village_hamlets`, controlled dimensions, explicit gender, year, publication state, source, notes, and a domain-specific unique key. | Recommended when the first multidimensional dataset is approved. |
| Reuse `village_household_welfares` | Covers welfare records only and contains individual reference codes; it is not representative of all residents or heads of household. | Rejected as the population source. |

Minimum future structured design: `village_id`, nullable `village_hamlet_id`, `year`, controlled `dimension` and `category`, controlled nullable `gender`, non-negative aggregate `value`, `unit`, `source`, `notes`, publication fields, and a unique business key. The exact key must follow the approved indicator definitions; no migration is authorized by this Phase 0 audit.

## Phase 3A — Geografi & Iklim Data Source Contract

### Source-of-Truth Decisions

- `geography.total_area`: `villages.area_km2` is the current primary summary. Do not replace it with a sum of land-use rows because those rows may be partial or use different units.
- `geography.land_use`: `village_land_use_areas` is the canonical per-village breakdown. Published rows are scoped by `village_id`; `fiscal_year` is nullable, so a filled year is a fiscal snapshot and null is an undated/current row. `area_value` is stored per label and any total is calculated only within a compatible unit/year dataset.
- `geography.hamlet_count`: count active `village_hamlets` for the current village. This is a current master-data count, not an annual snapshot.
- `geography.location`: `villages.latitude`, `longitude`, and optional `boundary_geojson` are current map configuration. Only `boundary_geojson` is a structured territorial boundary; cardinal boundaries have no structured source.
- `geography.climate_scalar`: use published `village_infographic_items` with `category=geografi_iklim` for simple aggregate elevation, temperature, rainfall, humidity, or a concise seasonal condition. The existing `year`, `unit`, `source`, and `notes` fields are mandatory contract metadata for this domain: a filled year is annual, while null is current/general.

### Limits and Migration Decision

`village_infographic_items` is sufficient for simple scalar climate indicators and avoids a duplicate schema. It is not valid for a complex time series, station-level observations, a geographic hierarchy, or multidimensional climate breakdowns; those requirements would need a separately approved source later.

**MIGRATION REQUIRED: NO.** Phase 3B can use the existing configuration, land-use, hamlet, and flexible scalar-indicator sources. Missing cardinal boundaries and complex climate data remain documented gaps, not implicit zero values.

## Phase 4 — Infrastruktur Data Source Contract

### Source-of-Truth Decisions

- `infrastructure.education`: published `village_assets` scoped to the current village with `type=pendidikan`.
- `infrastructure.health`: published `village_assets` scoped to the current village with `type=kesehatan`.
- `infrastructure.worship`: published `village_assets` scoped to the current village with explicit `type=tempat_ibadah`. `subcategory` is display metadata only and asset names must not be used for classification heuristics.
- Each facility count is calculated directly from its matching published asset records. The asset register is current/master data, not a historical series.

### Classification and Migration Decision

`VillageAsset::TYPES` is the controlled source for admin and public classification. The existing `type` column can represent worship facilities, so a new table or migration is not required. Public output is limited to name, optional subcategory, and optional address; internal description and contact fields are not part of this tab.

## Phase 5A — Ekonomi Data Source Contract

| Dataset | Source | Key fields | Year semantics | Publication | Status |
|---|---|---|---|---|---|
| Sarana/lembaga ekonomi | `village_assets` | `village_id`, `type IN (umkm, pasar)`, name/location fields | Current master; not a historical series | `is_published=true` | EXISTING STRUCTURED / CALCULATED |
| Keluarga penerima JPS menurut jenis | `village_infographic_items` | proposed controlled `category=ekonomi_jps`, `title` program, `value` aggregate, `unit=KK`, `year`, `source` | Exact annual aggregate; no cross-year fallback or mixing | `is_published=true` | EXISTING FLEXIBLE |
| Koperasi menurut jenis | `village_infographic_items` | proposed controlled `category=ekonomi_koperasi`, `title` type, `value` aggregate, `unit=unit`, `year`, `source` | Exact annual aggregate; no cross-year fallback or mixing | `is_published=true` | EXISTING FLEXIBLE |

### Source-of-Truth Decisions

- `economy.facilities` counts only published current-village assets classified as `umkm` or `pasar`. `aset_desa`, `fasilitas_umum`, and `lainnya` are not included. BUMDes and other economic institutions remain a gap until a controlled asset type or another approved source exists.
- `economy.jps_by_type` must use aggregate item rows in the `ekonomi_jps` category. It must not be derived from household welfare/desil records or any recipient-level identifier.
- `economy.cooperatives_by_type` must use aggregate item rows in the `ekonomi_koperasi` category. Do not also count assets for this metric; one public component has one primary source.
- The current `VillageInfographicItem` table has village scope, category, title, value, unit, year, source, notes, sorting, and publication fields. Phase 5B adds the controlled `ekonomi_jps` and `ekonomi_koperasi` category options, requires year and non-negative numeric value for those rows, and normalizes their units to `KK` and `unit` respectively in the existing admin CRUD.

**MIGRATION REQUIRED: NO.** The existing asset and flexible aggregate schemas represent all approved Phase 5 datasets; Phase 5B uses controlled category/validation and public-query work without a new table, model, or migration.

## Phase 6 — Pemerintahan Desa Data Source Contract

### Source-of-Truth Decisions

- `government.officials`: published `village_officials` scoped to the current village. The schema has no separate active/status field, so `is_published=true` is the public current-master lifecycle. Public output uses only name and position.
- `government.apbdes`: published `village_apbdes_items` scoped to the current village and one exact `fiscal_year`. Pendapatan, belanja, and pembiayaan are calculated from item `type`; surplus/defisit is `pendapatan - belanja`. Published `village_apbdes_documents` remain the document registry and are not a publication gate for independently published item rows under the existing transparency semantics.
- `government.legal_products`: published `announcements` scoped to the current village with `type=peraturan`. This is the existing regulation/product-hukum model; news, ordinary announcements, and APBDes records are excluded.

### Year and Publication Rules

APB Desa uses the selected fiscal year or the latest year with published APB item rows. An explicitly selected year with no published rows remains empty and never falls back to another year. Officials and legal products are current public registers, not part of the APB annual snapshot.

**MIGRATION REQUIRED: NO.** Existing official, APBDes, and regulation sources provide the required fields, publication state, and village scope.

## Phase 7A — Kesehatan Data Source Contract

| Dataset | Source | Key fields | Year semantics | Unit | Publication | Status |
|---|---|---|---|---|---|---|
| `health.disease_counts` | `village_infographic_items` | `village_id`, controlled `category=kesehatan_penyakit`, `title` (disease label), `value`, `unit`, `year`, `source`, `notes` | Exact annual aggregate. `year` is required for this category; a selected year with no rows remains empty and rows from other years are never mixed or used as fallback. | `kasus` canonical, unless the supplied aggregate explicitly guarantees unique people, in which case `orang` may be used and must be labelled accordingly. | `is_published=true`, scoped to the current village | EXISTING FLEXIBLE / IMPLEMENTED |

### Source-of-Truth Decisions

- No dedicated disease, morbidity, patient, or health-statistics model/table exists in the targeted audit. `village_assets.type=kesehatan` remains only the source for health facilities and must not be used to infer disease prevalence.
- `village_infographic_items` already provides village scope, category, annual field, label, scalar value, unit, source metadata, notes, sorting, and publication state. It is sufficient for the required disease-type aggregate dataset without a new model or migration.
- Phase 7B adds `kesehatan_penyakit` as a controlled category in the existing item CRUD, requires a valid year and non-negative numeric value, defaults a blank unit to `kasus`, and preserves the disease name as data-driven `title`; no disease list is hardcoded in public logic.
- `kesehatan_sosial` remains for general scalar health/social indicators. It is not the primary source for the disease-by-type public component, preventing mixed semantics and duplicate sources.
- The record expresses an aggregate count. Because the existing schema cannot prove that a count represents unique individuals, `kasus` is the canonical unit. `orang` is permitted only where the source metadata explicitly establishes a unique-person count; the public label must then match that semantics.

### Privacy and Migration Decision

Only aggregate disease label, count, year, unit, and safe source metadata may be public. Names, NIK, address, date of birth, medical-record identifiers, individual diagnosis, household `reference_code`, and other patient-level data are prohibited from this dataset and its public output.

**MIGRATION REQUIRED: NO.** The existing flexible aggregate schema represents village, disease label, count, unit, required-by-category annual period, publication state, and source metadata. Phase 7B implements its controlled-category validation and public table without a new table, model, or migration.

## Phase 8A — SDGs Desa Data Source & Schema Contract

| Dataset | Source | Key fields | Year semantics | Score semantics | Publication | Status |
|---|---|---|---|---|---|---|
| `sdgs.overall_score` | `village_sdgs_scores` | `village_id`, `year`, `overall_score`, `source`, optional internal `notes`, `is_published`, `published_at` | One exact annual village snapshot. A selected year without a published snapshot remains empty; never fall back or mix years. | Current entered/imported total. It is never replaced by an average of goals. Its `source` text alone does not establish that it is an official SID result or a reproducible calculation. | Published parent record scoped to the current village | IMPLEMENTED / ADMIN + PUBLIC |
| `sdgs.goal_scores` | `village_sdgs_goal_scores` | `village_sdgs_score_id`, `goal_number`, `score` | Child rows belong to the same resolved parent snapshot year. Partial rows are allowed. | Current entered/imported score per legacy Goal 1–18; numeric and non-negative. It is not automatically an official or calculated score. | Parent must be published; public query returns only its children | IMPLEMENTED / ADMIN + PUBLIC |

### Source-of-Truth Decisions

- No dedicated SDGs model/table, goal-number field, or SDGs score source was found in the targeted audit. `VillageInfographicItem` has scalar fields and metadata but no controlled stable goal identifier.
- `sort_order` cannot become the canonical Goal 1–18 identity: it is a general ordering field, is not range-constrained to 1–18, and has no database uniqueness for one goal per village/year. The existing category/title duplicate rule also cannot prevent two different titles using the same goal number.
- The current parent total is a distinct entered/imported value, one per village/year. Goal scores must never be summed or averaged to replace it. Phase 8D supersedes the earlier assumption that the existing `source` text proves official provenance.
- `goal_number` is the canonical database key. Official display name, controlled visual color, and optional icon should be an application mapping keyed by Goal 1–18, not editable metadata on annual score rows. This supports cards/grid and the later bar chart without duplicating visual data in storage.
- Partial snapshots may publish available Goal rows and render missing goals as unavailable. A computed average is permitted only as a non-blocking data-quality check when all 18 goals are present; it is not an official score and is not shown as a substitute total.
- `sdgs.goal_scores` is the single source for both the 18-goal cards/grid and the bar chart. The chart is presentation of the already-resolved goal dataset, performs no Blade database query, and stores no chart-specific values, colors, or bar heights. Overall score, grid, and chart must share the same resolved SDGs year.
- The public payload exposes only resolved year, the entered/imported overall score, optional source, and normalized Goal presentation data. Internal notes, identifiers, timestamps, and admin metadata are excluded. The chart filters only available Goal rows from that same normalized collection; missing Goals remain unavailable in the grid and never become zero-valued bars.

### Proposed Schema and Integrity Rules

`village_sdgs_scores`: `id`, `village_id`, `year`, `overall_score`, `source`, optional internal `notes`, `is_published`, `published_at`, timestamps; unique `village_id + year`.

`village_sdgs_goal_scores`: `id`, `village_sdgs_score_id`, `goal_number`, `score`, timestamps; unique `village_sdgs_score_id + goal_number`; validation constrains `goal_number` to 1–18.

At the time of Phase 8A the score range was not verified. Phase 8D confirms that the current public SID page states a 0–100 scale for its displayed 18-goal profile, but this does not supply a stable 18-goal calculation formula or validate any local entry. Source metadata is held once on the parent snapshot and can support public text such as `Sumber: Data SDGs Desa Tahun 2026`; it is not sufficient provenance for an official claim.

### Migration and Admin Decision

**MIGRATION REQUIRED: IMPLEMENTED.** The dedicated parent/child schema provides stable goal identity, per-snapshot uniqueness, deterministic ordering, one parent overall value, and safe annual publication semantics. The Phase 8B controlled admin workflow stores only provided Goal rows, treats blank as unavailable rather than zero, and keeps parent publication as the child-publication gate.

## Phase 8D — Official SDGs Desa Calculation Standard Audit

### Authority and Version Finding

The audit used official sources in this order: Kemendesa/SID, JDIH Kemendesa, then Denpasar official pages. The current SID public page presents **18 focus goals** and a **0–100 score scale**. A 2021 Kemendesa technical document describes the historical 18-goal framework with 222 indicators. However, the current JDIH **Permendesa Nomor 13 Tahun 2025 tentang Pedoman Sistem Informasi Desa** defines **17 SDGs Desa goals**, places the detailed goal/target/indicator list in Lampiran I, and states that calculation formulas belong in Minister-established indicator metadata and that measurement is performed digitally in SID.

Audit source register: [SID SDGs Desa](https://sid.kemendesa.go.id/sdgs), [JDIH Kemendesa 2021 18-goal/222-indicator document](https://jdih.kemendesa.go.id/public/documents/1622520905__nomor__tahun_2021.pdf), [Permendesa Nomor 13 Tahun 2025](https://jdih.kemendesa.go.id/public/documents/d09de79c-b8fb-4951-b26d-ceb2bcec9f10Peraturan_Menteri_Desa_dan_Pembangunan_Daerah_Tertinggal_Nomor_13_Tahun_2025_tentang_Pedoman_Sistem_Informasi_Desa.pdf), and [Denpasar official village SDGs page](https://www.danginpurikangin.denpasarkota.go.id/page/sdgs-desa).

The reviewed primary materials establish the indicator governance and some indicator definitions, but do **not** provide a complete, versioned public specification for: raw-variable normalization, denominator rules, direction of every indicator, missing-data treatment, per-indicator weights, per-goal aggregation, or 18-goal overall aggregation. No Denpasar-specific calculation formula or weighting standard was found; the official Denpasar village SDGs page reviewed identifies `sid.kemendesa.go.id/sdgs` as its source instead of publishing a local standard.

This is a material version mismatch, not an IDM issue. **IDM must not be used as a formula, proxy, weighting source, or fallback for SDGs Desa.**

### Required Score Vocabulary and Provenance Boundary

| Term | Meaning | Current status | Public rule |
|---|---|---|---|
| `sdgs.raw_data` | Atomic values collected from approved administrative data or the official SDGs questionnaire. May include restricted data and is not automatically public. | Not modeled as a complete official indicator dataset. | Publish only approved aggregates; never publish PII or household references. |
| `sdgs.indicators` | Versioned official indicator definitions, metadata, units, denominators, direction, normalization and weights. | Not modeled. The 2025 regulation assigns this metadata to the Minister. | Do not infer it from labels or current Webdesku fields. |
| `sdgs.calculated_score` | A reproducible output from retained raw/aggregate inputs and one approved formula version. | Not available. | Must show calculation standard/version and coverage; never be labelled official without authority. |
| `sdgs.official_score` | Score issued or exported from the authoritative government SID process, retained with verifiable reference and publication provenance. | Not proven by the current tables. | Display only after source mode and official reference are recorded. |
| current `village_sdgs_scores` / `village_sdgs_goal_scores` | Operator-entered or imported annual values with free-text `source`. | Retained unchanged; provenance is insufficient to classify each record. | Treat as `current_manual_score` until verified. |

The existing manual score source remains valid as historical/operator-entered content. It must not be overwritten, recomputed, silently converted to zero, or presented as the result of a new formula. Any later calculated score must be a separate record/output with a calculation trace; any official import must remain separately identifiable.

### Official Formula and Aggregation Decision

**No official formula is implemented or approved by this audit.** SID confirms the public scale, and the 2025 regulation confirms that formulas, data sources, disaggregation, and metadata are governed components, but the reviewed sources do not expose the complete machine-reproducible rule set needed to calculate either a Goal score or an overall score locally.

Consequently:

- Do not normalize current Webdesku values to 0–100 merely because SID displays that scale.
- Do not average, sum, weight, or otherwise derive the 18 Goals into an overall score.
- Do not calculate a Goal from an incomplete subset of indicators, or substitute a missing indicator with zero.
- Do not mix the historical 18-goal dataset with the current 17-goal Permendesa 13/2025 indicator standard under one unversioned `year` snapshot.
- Preserve the resolved-year guarantee already used by public UI, but postpone any change to score labels/provenance UI to a separately authorized implementation phase.

### Webdesku Source Mapping — Candidate Inputs Only

The following mapping is an audit of possible aggregate inputs, not an official crosswalk and not authority to calculate scores.

| Goal | Candidate Webdesku sources from Phase 2–8 | Coverage | Missing official-calculation requirements |
|---|---|---|---|
| 1 Poverty | `village_household_welfares`/desil, `village_populations`, `village_population_demographics` | Partial | Official poverty/extreme-poverty definitions, household/person denominators, social-protection and insurance coverage. |
| 2 Hunger | `village_infographic_items` (`ekonomi_jps` only indirectly) | Insufficient | Food availability, nutrition, agricultural and household food-security indicators. |
| 3 Health | `village_infographic_items` (`kesehatan_penyakit`), health `village_assets`, population data | Partial | Service coverage, maternal/child, nutrition, insurance, denominator and disease definitions. |
| 4 Education | `village_population_stats` (education), education `village_assets`, population data | Partial | Attendance/completion/access/quality indicators and age-specific denominators. |
| 5 Gender | Sex-disaggregated population/demographics; `village_officials` | Partial | Women's participation, protection, decision-making and other official indicator definitions. |
| 6 Water and sanitation | None | Insufficient | Household water, sanitation, quality, access and service-level data. |
| 7 Clean energy | None | Insufficient | Energy source, access, renewable-energy and household/service indicators. |
| 8 Inclusive economic growth | `village_assets` (`umkm`, `pasar`), `village_infographic_items` (`ekonomi_jps`, `ekonomi_koperasi`) | Partial | Employment, income/productivity, business coverage and required denominators. |
| 9 Infrastructure and innovation | `village_assets` | Partial | Network/service accessibility, quality, innovation and official coverage measures. |
| 10 Inequality | Demographics and desil aggregates | Partial | Official inequality, disability/migrant/protection and denominator definitions. |
| 11 Safe settlement | Geography/climate scalars, `village_assets`, `village_hamlets` | Partial | Housing, settlement safety, disaster-risk and basic-service measures. |
| 12 Sustainable consumption/production | None | Insufficient | Waste, production, resource-use and environmental practice indicators. |
| 13 Climate action | `village_infographic_items` (`geografi_iklim`), geography/land-use data | Partial | Risk, resilience, emissions/adaptation action and official indicator definitions. |
| 14 Marine ecosystem | None | Insufficient | Coastal/marine condition and management indicators; non-applicability must be governed, not assumed. |
| 15 Land ecosystem | `village_land_use_areas`, geography data | Partial | Biodiversity, forest/land condition, protection and restoration indicators. |
| 16 Peace, justice and institutions | `village_officials`, legal products/regulations, aggregate governance data | Partial | Security, justice, participation, service, rights and institutional-performance indicators. |
| 17 Partnership | `village_apbdes_items`/documents, regulations | Partial | Revenue-source detail, partnership, external support and formula-ready fiscal denominators. |
| 18 Dynamic institutions and adaptive culture | `village_officials`, regulations/legal products | Partial | Village/community/adat institutions, culture and adaptation indicators. |

`village_populations`, `village_population_stats`, `village_population_demographics`, `village_hamlets`, `village_assets`, `village_infographic_items`, `village_officials`, APBDes, and regulations remain their own domain sources. None is an authoritative substitute for a SID questionnaire response or an SDGs indicator definition.

### Future Data Model Gate

**ADDITIONAL MIGRATION REQUIRED: YES, but not in Phase 8D.** A future approved design must preserve at least: source mode (`official_import` or `calculated`), SDGs standard/version, official publication/reference, provenance timestamps, versioned indicator definitions, approved aggregate/raw inputs, value unit and disaggregation, coverage/quality state, calculation run/version, and immutable score provenance. The existing unique key `village_id + year` is insufficient if different official standards (for example, historical 18 versus current 17 goals) need to coexist for the same reporting year.

Because the official formula and formula-ready data are incomplete, **Phase 8E is `Missing Indicator Data Model`, not `Indicator Schema & Calculation Engine`**. Phase 8E defines the required model; Phase 8F may implement it only after the authoritative metadata is approved. Neither phase authorizes a rewrite of existing score records.

### Phase 8D Decision

**SAFE TO CALCULATE OFFICIAL SCORE: NO.** The audit is complete; the score-calculation work is intentionally blocked by absent formula/version/provenance specifications and incomplete candidate inputs, not by an application error.

## Phase 8E — SDGs Missing Indicator Data Model & Provenance Design

### Design Boundary

This is a conceptual contract only. It authorizes no migration, model, formula, calculation, UI, import, scraping, or change to existing scores. The design preserves the distinction between raw village-domain data, authoritative standard metadata, resolved indicator values, calculated results, and government-issued scores.

`village_populations`, welfare/desil, assets, APBDes, health aggregates, and every other existing domain source remain the raw source of truth. The SDGs layer may reference an immutable snapshot of their approved aggregate outputs; it must not become a duplicate manual database for population or other domain facts.

### Versioned Standard and Goal Catalog

The calculation domain must not assume that 18 Goals apply to every year. A future schema uses the following hierarchy:

```text
SDGs Standard (code + version + authority + effective period)
  -> Standard Goal (authoritative identity within that standard)
    -> Indicator Definition
      -> Semantic Source Mapping
      -> Village Indicator Value (annual, reproducible)
```

#### `sdgs_standards`

Purpose: one official methodology version, never inferred from a reporting year alone.

| Field | Design rule |
|---|---|
| `id` | Primary key. |
| `code`, `version` | Required controlled identity; unique together. |
| `name` | Required display name of the authority's standard/methodology. |
| `authority` | Required issuing authority. |
| `authority_reference`, `reference_url` | Required when available; record the official legal/publication reference rather than free-text attribution only. |
| `effective_from`, `effective_until` | Both nullable until an authoritative effective period is available. They define applicability without assuming that one version covers all years. |
| `metadata_status` | `INCOMPLETE` or `VERIFIED`; calculation is prohibited unless verified metadata is complete. |
| `notes`, `is_active`, timestamps | Administrative context only; `is_active` does not override the effective period. |

#### `sdgs_standard_goals`

Purpose: the goal catalogue belonging to one standard. This replaces a permanent application-level 1–18 calculation constraint in future calculation data.

Required fields: `id`, `sdgs_standard_id`, `goal_code`, optional `display_number`, `name`, optional `description`, `sort_order`, timestamps. `sdgs_standard_id + goal_code` is unique. Phase 8F.1 intentionally defers `target_code` until authoritative target metadata is available. `display_number` is presentation ordering, not a cross-version identity.

`App\Support\SdgsGoals` and the existing 18-goal rows remain unchanged as the current public presentation mapping. They are not the future authoritative calculation catalogue and are not removed in this phase.

### Indicator Definition and Mapping Status

#### `sdgs_indicators`

An indicator is attached to one `sdgs_standard_goal`, not directly to a permanent global goal number. Phase 8F.1 also stores `sdgs_standard_id` for direct standard-level uniqueness/querying. Required identity fields are `id`, `sdgs_standard_id`, `sdgs_standard_goal_id`, `indicator_code`, `name`, `sort_order`, and timestamps; `unit` is nullable until official metadata supplies it. `sdgs_standard_id + indicator_code` is unique. The model rejects an indicator when its selected Goal belongs to a different Standard; no database trigger is introduced. Both standard and indicator `metadata_status` default to `INCOMPLETE`.

The following authoritative-metadata fields are nullable until an approved source supplies them: `description`, `direction`, `numerator_definition`, `denominator_definition`, `formula_definition`, `weight`, `metadata`, and `authority_reference`. Null means **unknown**, not zero, equal weight, or a default formula.

#### `sdgs_indicator_source_mappings`

Purpose: a versioned crosswalk from one official indicator to one or more semantic Webdesku sources. Phase 8F.2 implements `id`, `sdgs_indicator_id`, `source_key`, `mapping_status`, nullable JSON `field_mapping`, nullable `transformation_definition`, `notes`, and timestamps. `field_mapping` and any transformation are implementation metadata, never public source labels; no mapping is seeded in this phase.

Controlled `mapping_status`:

| Status | Meaning |
|---|---|
| `direct` | The semantic source already represents the official value after only approved selection/filtering. |
| `derived` | The required source exists and an authoritative transformation/formula is recorded. |
| `partial` | Some required inputs exist, but the source, denominator, definition, or coverage is incomplete. |
| `missing` | The official indicator is known but its required source is absent. |
| `unmapped` | No authoritative indicator-to-source crosswalk has been established; this is the default. |

No mapping may be promoted from `PARTIAL` or `UNMAPPED` to `DIRECT` merely because a label appears similar.

### Semantic Source Lineage

Source lineage uses controlled semantic keys rather than table names as the SDGs contract. Initial candidate keys are:

```text
population.summary                population.religion
population.education              population.occupation
population.age                    population.demographics
desil.household_welfare           geography.profile
geography.land_use                geography.climate
infrastructure.education          infrastructure.health
infrastructure.worship            economy.jps
economy.cooperative               government.apbdes
government.legal_products         health.disease
```

Each resolved indicator value must retain a lineage snapshot containing at minimum the semantic source key, source period, selected aggregate scope, source reference/version when external, and the mapping revision used. Public output may name an approved source, but never exposes table names, household reference codes, personal records, or private calculation metadata.

### Annual Indicator Values and Status

#### `village_sdgs_indicator_values`

Purpose: one canonical reproducible village/year indicator observation under one known standard definition. Phase 8F.2 implements `id`, `village_id`, `sdgs_indicator_id`, `year`, nullable `value`, nullable `numerator`, nullable `denominator`, `source_key`, `source_type`, nullable `source_reference`, `calculation_status`, nullable JSON `source_lineage_snapshot`, nullable `observed_at`, and timestamps. The unique key is `village_id + sdgs_indicator_id + year`; revisioned calculation outputs remain deferred to Phase 8F.3. `source_type` is controlled as `domain_snapshot`, `external_official`, or `manual_verified`; it describes origin, not authority to calculate a score.

`value`, `numerator`, and `denominator` are null when unavailable. Zero is stored only when an approved source officially supplies zero.

Controlled `calculation_status`:

| Status | Meaning |
|---|---|
| `available` | Value and required lineage are available; it does not by itself mean a score can be calculated. |
| `missing_source` | Required source for the requested year is absent. |
| `partial_source` | Some source inputs exist, but required coverage/fields are incomplete. |
| `missing_metadata` | Indicator metadata needed to interpret or derive the value is not verified; this is the storage default. |
| `standard_metadata_incomplete` | The standard's required indicator catalogue is not complete enough to assess coverage. |
| `not_calculable` | The value or a score cannot be produced under the approved methodology. |

For annual indicators, all required sources must use exactly year `Y`. There is no silent fallback from 2026 to 2025. A current/master source can only be used if the authority explicitly defines it as non-annual; otherwise it yields `PARTIAL_SOURCE` or `NOT_CALCULABLE` for year `Y`.

### Current Webdesku Crosswalk

This is a candidate-source inventory, not a formula or a claim of direct compliance. It deliberately uses `UNMAPPED` when the audited official material does not establish an indicator identity/crosswalk.

| Domain | Candidate official indicator / source-key | Status | Reason |
|---|---|---|---|
| Kependudukan | `population.summary`, `population.education`, `population.demographics` | `UNMAPPED` | Aggregates exist, but the reviewed authority material does not provide an approved local crosswalk, denominator, or formula for a score. |
| Desil | Goal 1 poverty/extreme-poverty indicators; `desil.household_welfare` | `PARTIAL` | Desil is not an official poverty/extreme-poverty classification or complete social-protection dataset. |
| Geografi | Goals 11, 13, 15; `geography.profile`, `geography.land_use`, `geography.climate` | `UNMAPPED` | Area, land-use, and scalar climate data do not establish the official risk/ecosystem indicator mapping. |
| Infrastruktur | Goals 3, 4, 9; `infrastructure.education`, `infrastructure.health`, `infrastructure.worship` | `UNMAPPED` | Facility registers are current master data; coverage, quality, and official denominators are not established. |
| Ekonomi | Goal 8; `economy.jps`, `economy.cooperative` | `UNMAPPED` | JPS/cooperative aggregates do not establish employment, productivity, or other official indicator semantics. |
| Pemerintahan | Goal 17 indicator 17.1.2 (PADes proportion) candidate; `government.apbdes` | `PARTIAL` | Official identity is listed, but current APBDes data does not yet establish the required PADes component and complete fiscal denominator. |
| Pemerintahan | Goals 16/18; `government.legal_products` | `UNMAPPED` | A legal-product count cannot be treated as a governance, justice, institutional, or cultural indicator without a crosswalk. |
| Kesehatan | Goal 3; `health.disease` | `UNMAPPED` | Disease aggregates lack the required health-service, population, and official indicator definitions. |

### Score Result, Provenance, and Immutability

Future score records require an explicit origin:

| Origin | Required provenance | Public terminology |
|---|---|---|
| `OFFICIAL_IMPORT` | Authority, official reference/export, source date/version when available, imported/recorded timestamp, and importer audit context. | `Skor SDGs Desa — Sumber Resmi` |
| `CALCULATED` | Standard/version, completed calculation run, factual completeness, calculation timestamp, and immutable lineage snapshot. | `Hasil Perhitungan Data Desa` |
| `LEGACY_UNVERIFIED` | Existing free-text source and original timestamps only. | Do not label as official or calculated until verified. |

Phase 8F.3 keeps the existing `village_sdgs_scores` parent and `village_sdgs_goal_scores` children readable, then adds provenance to the parent rather than creating a parallel score-result table. A goal child inherits the parent provenance; it does not have a second provenance or calculation dataset. This preserves the current 18-goal snapshot contract without relabelling legacy data as either official or calculated.

`village_sdgs_scores` now carries controlled `score_mode` (`legacy_unverified`, `official_import`, or `calculated`), nullable `sdgs_standard_id`, nullable `calculation_run_id`, nullable `authority`, nullable `official_reference`, nullable `source_version`, nullable `source_date`, nullable `verified_at`, and controlled `provenance_status` (`legacy_unverified`, `documented`, or `verified`). Existing rows receive the database default `legacy_unverified` for both mode and provenance; no migration promotes a record to `official_import`.

`official_import` requires a non-empty authority and official reference, and may record source version/date when supplied by the authority. It cannot point at a calculation run. `calculated` requires a completed run plus the same village, year, and standard on the parent score and run. The mode is provenance only: Phase 8F.3 does not calculate, normalize, derive, or publish any new score.

### Phase 8F.4 Admin Provenance Workflow

The normal SDGs admin form exposes only two operator-friendly modes:

| Operator mode | Stored mode | Rules |
|---|---|---|
| `Data Manual / Belum Terverifikasi` | `legacy_unverified` | `source` remains optional descriptive text. Authority and official reference are not required, and the public page must not claim the data is official. |
| `Data Resmi Pemerintah` | `official_import` | Authority and official reference are required; source version/date remain optional when unavailable from the authority. The recorded provenance is verified by the authorized operator. |

`source` is descriptive compatibility text, `authority` is the issuing institution, and `official_reference` is the verifiable official record. A legacy row is never promoted because its free-text source happens to look official. The Phase 8F.4 backfill updates only blank provenance/mode values to `legacy_unverified`; it does not change score values, Goal children, or rows already explicitly classified.

Operators may intentionally downgrade `official_import` to `legacy_unverified`; that transition clears authority, official reference, source version, source date, and verification timestamp so stale official metadata cannot remain attached. `calculated` is not an operator-selectable mode. If a future calculated record is visible in the existing CRUD, its provenance, scores, and Goal rows are read-only until a dedicated system workflow is approved.

Public terminology is mode-specific and escaped as plain text: `official_import` may show `Sumber Resmi` plus its authority/reference, `legacy_unverified` shows only `Sumber data tercatat`, and `calculated` shows `Hasil Perhitungan Data Desa`. An official reference that happens to contain a URL is displayed as text; no user-supplied HTML is rendered.

#### `village_sdgs_calculation_runs`

A dedicated run header is necessary for reproducibility without duplicating raw domain data. `village_sdgs_calculation_runs` records village, standard, year, controlled technical `status` (`pending`, `incomplete`, `not_calculable`, or `completed`), standard metadata status, controlled factual completeness (`standard_metadata_incomplete`, `missing_sources`, `partial`, or `complete`), start/calculation timestamps, and nullable aggregate-only `source_snapshot`/`result_snapshot` JSON plus notes. A run header is not an official result and does not itself create a score.

Completed runs are immutable at the model layer. If a raw domain source changes, a future approved workflow must create a new run; it must not rewrite the completed run or its linked calculated score. Completeness is reported as `available indicators / required indicators` only when the authoritative required catalogue is complete. Otherwise use `STANDARD_METADATA_INCOMPLETE` and do not show a percentage. Snapshots must remain aggregate-only and must never include household reference codes, personal records, or other PII.

### Future Admin and Import Workflow

Conceptual operator workflow:

```text
SDGs Desa -> choose reporting year and standard/source
           -> Periksa Data (available, missing, partial, unmapped)
           -> Hitung dari Data Desa (only for an approved, complete methodology)
           -> or Catat Data Resmi (verified SID/government import)
```

`Catat Data Resmi` is separate from calculation. Future import options are manual verified entry, CSV/Excel only when an official export exists, and API only when an official documented API exists. No unofficial scraping is authorized.

When a required value has no valid existing domain home, create or extend the appropriate domain model only after its domain contract is approved. `VillageInfographicItem` must not become a catch-all SDGs data-entry table.

### Phase 8F Migration Plan

1. **8F.1** — create versioned standards, standard goals, and indicator definitions; load no speculative formulas or weights.
2. **8F.2** — create semantic indicator-source mappings and annual indicator values with immutable lineage/status metadata.
3. **8F.3** — create calculation runs and add controlled provenance to the existing score parent; child goals inherit that provenance and no calculation is implemented.
4. **8F.4** — completed safe legacy backfill and explicit admin provenance workflow; calculated remains system-only and legacy is never converted automatically.
5. **Future** — only after metadata approval, implement authorized calculation with a dedicated system workflow and targeted tests.

**ADDITIONAL MIGRATION REQUIRED: COMPLETED in Phase 8F.**

### Phase 8E Decision

**SAFE TO CALCULATE OFFICIAL SCORE: NO.** No speculative formula, proxy indicator, zero-fill, or historical/current goal-version reconciliation is authorized.

## Phase 2B — Multidimensional Population Contract

### Decision

**Recommended: Option B, one dedicated `village_population_demographics` table for hamlet, citizenship, and ethnicity.** It is a population-specific aggregate table, not a generic cross-domain indicator store.

| Option | Decision | Reason |
|---|---|---|
| A. Extend `village_population_stats` | Rejected | Its one-dimensional `category + label + value` contract becomes ambiguous once hamlet and gender dimensions are nullable. |
| B. Dedicated demographic table | Recommended | Keeps the three related multidimensional aggregates together with explicit dimensions, stable uniqueness, and no personal data. |
| C. Separate table per dimension | Rejected | The three tables would duplicate lifecycle, publication, validation, export, and data-quality logic without a current domain-specific benefit. |

### `population.by_hamlet_gender`

- Source table: `village_population_demographics`, `dimension = hamlet`.
- Relationship: `village_hamlet_id` is required; the displayed name comes from `village_hamlets`, never a user-entered hamlet string.
- Calculation: group `gender = laki_laki` and `gender = perempuan` rows; total per hamlet is calculated, never stored.
- Year/publish: exact yearly snapshot; public output is limited to published records in the current village.
- Data quality: compare sums by gender with `village_populations.male` and `.female` for the same year; mismatch is a non-blocking warning with source/notes review.

### `population.by_citizenship_gender`

- Source table: `village_population_demographics`, `dimension = citizenship`.
- Relationship: no master table is required. `segment_label` preserves the administrative display name and `segment_key` stores its normalized, application-derived key; this allows official categories beyond WNI/WNA without a migration.
- Calculation: group male/female rows by citizenship label; total per label is calculated.
- Year/publish: exact yearly snapshot; current-village published rows only.
- Data quality: compare gender sums with the population summary for the same year; mismatch is non-blocking and must be visible to operators.

### `population.household_head_gender`

- Source table: `village_population_stats`, with a future controlled category `kepala_keluarga_gender` and labels `Laki-laki`/`Perempuan`.
- Calculation: total headed households is the sum of the two category values; do not use `village_household_welfares.head_gender`.
- Year/publish: exact yearly snapshot and existing publication rule.
- Data quality: compare the category sum with `village_populations.households` for the same year. This is a service/form validation warning, not a cross-table database constraint.

### `population.ethnicity`

- Source table: `village_population_demographics`, `dimension = ethnicity`.
- Relationship: `segment_label` is a dynamic source-provided ethnicity name; no enum or master table is justified now. `segment_key` is its normalized key.
- Calculation: group `gender = laki_laki` and `gender = perempuan` rows by ethnicity label; total per ethnicity is calculated, never stored.
- Year/publish: exact yearly snapshot; current-village published rows only.
- Data quality: sum both gender rows against the population total for the same year; mismatch is non-blocking.

### Schema Specification for Phase 2C

**TABLE:** `village_population_demographics`

**FIELDS:**

- `id`
- `village_id` foreign key, cascade on delete
- `year` unsigned small integer
- `dimension` string (application-controlled: `hamlet`, `citizenship`, `ethnicity`)
- `village_hamlet_id` nullable foreign key to `village_hamlets`, null on delete
- `segment_key` string (non-null normalized application key; `hamlet:{id}` for hamlet rows)
- `segment_label` nullable display label; required for citizenship/ethnicity and unused for hamlet display
- `gender` string (application-controlled: `laki_laki`, `perempuan`)
- `value` unsigned integer aggregate
- `source` nullable string
- `notes` nullable text
- `sort_order` unsigned integer
- `is_published` boolean
- `published_at` nullable timestamp
- timestamps

**UNIQUE:** `village_id + year + dimension + segment_key + gender`. `segment_key` and non-null `gender` avoid MySQL nullable-unique loopholes.

**INDEX:** `village_id + year + dimension` and `is_published + sort_order`; the foreign key keeps the hamlet lookup indexed.

**CALCULATED:** total per hamlet/citizenship is `SUM(value)` across male/female; no `total` column is stored.

**DO NOT STORE:** NIK, names, addresses, household reference codes, or any other individual data.

### Phase 2C Implementation

- [x] Create migration and model for `village_population_demographics`.
- [x] Add village/hamlet relationships and controlled dimension/gender constants.
- [x] Add Form Request validation and uniqueness validation; a hamlet key is always derived as `hamlet:{id}`.
- [x] Extend `VillagePopulationStat` category choices for household-head gender.
- [x] Build authorized admin CRUD and focused tests.
- [x] Add public rendering with independent empty states and non-blocking quality warnings; source rows remain aggregate and published-only.

## Findings and Next Gate

- `HomeController::infografis()` currently aggregates datasets and passes unused APBDes/governance variables. Blade performs several population calculations. These are refactor candidates for Phase 9, not a Phase 0 code change.
- The population `year` filter is only a partial contract: it drives the population-stat query but derives available years from `village_populations` only.
- There is no dedicated feature test for `/infografis`; existing tests cover aggregate indicator CRUD and the separate `/statistik` pipeline.
- `IdentifyVillage` retains legacy subdomain lookup before falling back to the first village. It conflicts with the documented single-village target but is outside this audit scope and requires a dependency audit before change.

## Phase 0 Completion Evidence

- Admin CRUD audit: `VillagePopulationController`, `VillagePopulationStatController`, and `VillageInfographicItemController` provide role-protected CRUD, validation, and publish state. Population and population-stat controllers still use legacy `Village::first()` and do not define an explicit current-village scope; in this single-village deployment that is operationally consistent but should be simplified only in a separately scoped refactor. Population-stat rows also have no business-key duplicate validation.
- Test audit: `VillageInfographicItemCrudTest`, `VillageHamletCrudTest`, `VillageHouseholdWelfareCrudTest`, `DesilAnalysisTest`, and `StatisticsReportTest` cover related CRUD, aggregate-public-data, and statistics behavior. There is no dedicated feature coverage for `/infografis`; add it with the Phase 1/2 implementation rather than inventing a parallel production contract during this audit.
- Verification: the five audited test classes pass with 20 tests and 165 assertions.

Next: Phase 1 may begin only with a narrowly scoped tab-navigation change that consumes this contract; do not create a migration until the relevant later-phase dataset contract is approved.
