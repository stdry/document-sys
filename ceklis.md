Ringkasan kondisi saat ini (berdasarkan codebase docsys)
Stack & arsitektur
- Backend: Laravel 11 (composer.json), PHP 8.2, auth Breeze.
- Frontend: Livewire 3 + Blade + Tailwind/Vite (resources/views/livewire/*, app/Livewire/*).
- Storage: local/public disk (Storage::disk('public'), path uploads/...).
- DB: migrasi Laravel (folder/file/attachment/activity/share/metadata/permission dll).
- Dependensi relevan sudah ada tapi sebagian belum matang: spatie/laravel-permission, alimranahmed/laraocr, google/cloud-document-ai, convertapi, phpoffice/*, PDF libs, dsb.
Fitur yang sudah ada (sebagian prototipe)
- Struktur folder/file dasar: model Folder (tree via nevadskiy/laravel-tree), File, Attachment (app/Models/*).
- Upload file & versi dasar: upload di folder/file, versi lewat attachments, restore versi (app/Livewire/Folder/Index.php, app/Livewire/File/Index.php).
- Sharing dasar: share by link/email (FileShare, FileController::share_by_link/download/preview, EmailController).
- Approval/workflow dasar: field approval di folder/file, mail approval/share, halaman approval (FolderApproval, File/Approval, routes public approval).
- Metadata dasar: model/tabel metadatas + CRUD Livewire (app/Livewire/Metadata/Index.php).
- Audit/activity dasar: Activity model + pencatatan sebagian aksi (upload/lock/duplicate).
- Manajemen akun: user/user group/password policy/access overview routes & Livewire pages ada.
- Recycle bin, search, dashboard, profil, permission tables (Spatie) terpasang.
Temuan teknis penting (perlu dibenahi saat penyesuaian)
- Banyak logic belum production-ready: hardcoded secret ConvertApi (FileController, File/Index), duplikasi route public, download/preview memakai path/nama file yang tidak konsisten, EmailController duplikat field & subject tidak tepat.
- Kontrol akses belum granular seperti Folderit (baru fondasi role/permission).
- OCR/search/preview/versioning/workflow ada “bibit”, tapi belum menjadi alur DMS end-to-end.
- README masih default Laravel (belum dokumentasi produk).
Target acuan (Folderit.com)
Fokus kapabilitas Folderit yang dijadikan patokan:
- Manajemen dokumen aman: RBAC granular, sharing terkontrol, audit trail, versioning, recycle bin.
- Discovery: OCR full-text search, metadata custom, filter, relasi dokumen.
- Workflow & compliance: approval/review/acknowledgement/e-sign, template workflow, trigger otomatis, reminder, numbering, retention, ringkasan workflow.
- Operasional: dashboard/reporting, notifications/watch, access overview, email import.
- Ekstensi: eForms/records, integrasi (M365/DocuSign/SSO/API), watermark, doc generation, mobile/sync (fase lanjut).
Gap analysis (ringkas)
Area	Kondisi Docsys sekarang	Target gaya Folderit	Gap
Struktur dokumen	Folder/file/attachment dasar	Folder tree matang + relasi dokumen + URL item + operasi bulk	Sedang-Besar
Upload & preview	Upload lokal, preview file langsung, konversi JPG parsial	Preview aman multi-format, thumbnail, viewer konsisten, upload besar/drag-drop	Besar
Versioning	Ada attachments (versi manual)	Version history penuh, compare/restore jelas, metadata versi/audit	Sedang
Search	Route search ada	Full-text + OCR + metadata filter + saved filter	Besar
Metadata	Model metadata ada (per file/folder)	Custom metadata schema per tipe/folder, field types, validasi, filter/list	Besar
Permission & sharing	Spatie terpasang, share link/email dasar	RBAC granular (preview/upload/download/editor/custom), group/user, akses per folder/file, public link policy	Besar
Workflow	Approval dasar (sebagian)	Workflow builder multi-step (serial/parallel), template, trigger, due date, reminder, acknowledgement, e-sign, summary	Besar
E-sign	Ada jejak eksperimen (AirSlate/FPDI/TCPDF)	E-sign flow terintegrasi + audit + status dokumen	Besar
Audit & reporting	Activity log dasar	Audit trail lengkap + dashboard admin/user + export report	Sedang-Besar
Retention & numbering	Field/kolom sebagian ada	Kebijakan retensi otomatis + penomoran dokumen otomatis	Sedang
Notifikasi	Email share/approval terbatas	In-app + email notifications, watch file/folder, reminder center	Sedang
Admin/settings	Halaman akun/policy ada	Pengaturan organisasi, password policy nyata, SSO/2FA, branding, storage policy	Sedang-Besar
Integrasi/API	Belum jelas	REST API stabil, webhook, M365/DocuSign/SSO (bertahap)	Besar
UX “Folderit-like”	UI Livewire/Metronic campuran	UX DMS sederhana: list/grid, side panel, breadcrumb, bulk actions, context menu, empty states	Sedang
Rencana penyesuaian komprehensif (bertahap)
Fase 0 — Fondasi & stabilisasi (wajib sebelum fitur besar)
Tujuan: membuat basis aman dan konsisten.
- Audit & rapikan domain model: standarisasi File/Attachment/Folder/FileShare/Activity/Metadata/UserGroup.
- Perbaiki bug kritis: route duplikat, path download/preview, konsistensi nama file/ext, email payload, validasi upload.
- Keamanan dasar: pindahkan secret ke .env/config, hapus hardcoded credential, policy authorization Laravel untuk semua aksi file/folder.
- Storage abstraction: service layer untuk simpan/ambil/hapus file (siap pindah ke S3/MinIO nanti).
- Event/audit service terpadu: semua aksi penting mencatat Activity (view/download/share/permission/workflow).
- Definisi ulang “version”: 1 file = banyak attachment versi; tetapkan aturan “current version”.
Deliverable: DMS core stabil (upload, browse, download, preview, permission dasar) + log konsisten.
Fase 1 — Core DMS yang “terasa seperti Folderit” (MVP produk)
1. Navigasi & pengalaman dokumen
- Perbaiki UI folder browser (breadcrumb, list/grid, sorting, pagination/lazy load).
- Aksi dokumen: rename, move, copy/duplicate, delete/restore, multi-select bulk actions.
- Panel detail file: metadata, versi, aktivitas, sharing, workflow status.
2. Permission & sharing yang benar
- RBAC granular per folder/file (inherit + override): view/preview-only, upload-only, download, edit, manage/share.
- Implementasi via Spatie Permission + policy/gate + pivot akses resource (user/group).
- Share link: token aman, expiry, role (preview/download), revoke, audit akses publik.
- Halaman “Access overview” fungsional (siapa punya akses ke apa).
3. Versioning & preview
- Riwayat versi lengkap (who/when/size/comment), restore, download versi tertentu.
- Previewer seragam (PDF/image/office via konversi terkontrol); fallback download aman.
- Kunci file (check-in/out sederhana) untuk mencegah konflik edit.
4. Metadata & pencarian
- Metadata schema: definisi field (text/number/date/dropdown/boolean), scope folder/tipe dokumen, required.
- Form metadata saat upload/edit + tampilan kolom.
- Search v1: nama, metadata, uploader, tanggal, tipe; filter di UI.
- Dasar OCR/indexing (async job): ekstrak teks saat upload untuk PDF/gambar/office.
Fase 2 — Workflow, compliance, dan otomasi
1. Workflow engine
- Model workflow generik: template, instance, steps, assignees, due date, status, comments/decisions.
- Tipe step: approval, review, acknowledgement (MVP workflow); e-sign fase 2.1.
- Mode serial/parallel sederhana + aturan resolusi (all/any/majority).
- Trigger: manual + otomatis saat file masuk folder.
- Notifikasi email + in-app task list (“My tasks / pending approvals”).
2. Compliance features
- Retention policy: aturan per folder/file, jadwal arsip/hapus, log eksekusi.
- Document numbering: pola nomor per folder/tipe (prefix/date/counter/metadata).
- Audit trail lengkap & dapat diekspor (CSV/PDF).
- Dashboard admin: pending workflow, due/overdue, storage usage, aktivitas terbaru.
3. Reminder & watch
- Reminder untuk file/folder/tugas (one-time/recurring).
- Watch/subscribe perubahan dokumen/folder.
Fase 3 — Kapabilitas lanjutan (diferensiasi Folderit-like)
- E-sign terintegrasi (internal sederhana dulu; opsi DocuSign adapter).
- E-forms/records (submission sebagai record terstruktur + metadata + workflow).
- Email-to-folder import (mailbox ingestion).
- Template-based document generation (ODT/DOCX -> PDF) dari metadata/e-form.
- SSO (Entra/Google), 2FA, password policy enforcement nyata.
- Watermark dinamis preview/download, URL item/embed.
- Public REST API + webhook + audit API access.
Fase 4 — Skala & produk matang
- Multi-tenant/branches (workspace terpisah per unit usaha) bila dibutuhkan.
- Desktop sync/mobile app (setelah API & permission stabil).
- Optimasi performa (queue, indexing, caching, object storage, antivirus scan).
- Hardening: enkripsi at-rest/in-transit policy, backup/restore runbook, observability.
Prioritas MVP yang paling berdampak (disarankan mulai dari sini)
1. Fondasi + permission + sharing aman (tanpa ini fitur lain berisiko).
2. Folder/file UX + versioning + preview yang rapi.
3. Metadata schema + search/filter + OCR async.
4. Workflow approval/acknowledgement + task/notification.
5. Audit dashboard + retention + numbering.
Usulan desain teknis (selaras dengan codebase saat ini)
- Tetap Laravel + Livewire untuk kecepatan, tapi pecah logic ke Service/Action classes (hindari Livewire component terlalu gemuk).
- Tambah tabel/domain: document_versions (atau formalisasi attachments), document_permissions, share_links, workflow_templates/workflows/workflow_steps/workflow_actions, reminders, document_number_sequences, retention_policies, notifications, saved_searches.
- Gunakan Policies/Gates untuk semua endpoint/Livewire action; cek juga di query scope.
- Gunakan Queue jobs untuk OCR, konversi preview, pengiriman email, retention.
- Gunakan Laravel Scout / database fulltext / Meilisearch (bertahap) untuk pencarian; simpan teks OCR terindeks.
- Simpan file dengan key internal (UUID/path), tampilkan nama asli; jangan percaya nama file user untuk path.
Risiko & keputusan yang perlu dikunci
- Ruang lingkup: tiru “mirip Folderit” secara UX/fitur inti, bukan semua fitur enterprise sekaligus.
- Preview/OCR: pilih engine (mis. LibreOffice+Imagick/Tika/Document AI) sesuai biaya & akurasi.
- E-sign legal: internal tanda tangan sederhana vs integrasi (DocuSign) punya implikasi hukum/biaya.
- Storage: tetap local dulu atau langsung S3-compatible.
- Multi-tenant/branch: tentukan sekarang karena memengaruhi skema permission/data.
- Kompatibilitas data lama: perlu migrasi data dari struktur attachment/metadata saat ini.
Langkah berikutnya (praktis)
1. Kunci scope MVP (Fase 0–1 + workflow dasar Fase 2).
2. Buat backlog tiket per modul (DB migration, service, policy, UI, test).
3. Mulai dari Fase 0: “stabilisasi + security + permission model” (paling murah memperbaiki sekarang).
4. Setelah itu implementasi modul berurutan: Sharing/Permission -> Versioning/Preview -> Metadata/Search -> Workflow.
Catatan: Saya menjadikan folderit.com (halaman fitur/pricing) sebagai referensi target. Link YouTube yang Anda kirim tidak bisa saya analisis isinya langsung dari sini, tapi jika Anda sebutkan poin fitur spesifik dari video itu, saya bisa memetakan poin tersebut ke backlog/fase di atas. Jika Anda mau, saya bisa lanjutkan dengan memecah rencana ini menjadi backlog sprint (mingguan) + daftar perubahan schema DB + daftar file/module yang akan disentuh.
Plan · Big Pickle · 2m 32s · 51.3 tok/s
↳ Explore finished · Explore docsys codebase
+1 thought
Catatan referensi
- Referensi target: saya gunakan halaman publik Folderit (fitur/pricing) sebagai acuan kapabilitas.
- Video YouTube (mLHLuybkYLw): saya tidak bisa memutar/menganalisis isi videonya langsung dari environment ini. Plan di bawah mencakup fitur yang umum ditonjolkan Folderit; jika ada alur spesifik dari video (mis. tampilan/flow tertentu), itu bisa dipetakan ke fase backlog tanpa mengubah struktur rencana.
1) Kondisi Docsys saat ini (As-Is)
Basis codebase (/Users/user/Project/docsys)
- Stack: Laravel 11 + PHP 8.2, Livewire 3, Blade, Tailwind/Vite, Breeze auth, Spatie Permission (terpasang), tema Metronic.
- Domain utama: Folder (tree), File, Attachment (versi), FileShare, FileApproval/FolderApproval, Activity, Metadata, Tag, User/UserGroup, GlobalSetting.
- Modul yang sudah ada: browse folder/file, upload + versi attachment dasar, share link/email, approval dasar, metadata dasar, audit/activity dasar, search (nama/metadata/OCR/notes), dashboard metrik, user/group, password policy setting, recycle bin, profile.
- Lokasi logic utama: routes/web.php, app/Livewire/Folder/Index.php, app/Livewire/File/Index.php, app/Livewire/Search.php, app/Http/Controllers/FileController.php, app/Models/*, database/migrations/*.
Temuan teknis yang memengaruhi rencana
- RBAC belum enforced (Spatie ada, policy/gate/route middleware belum konsisten).
- Banyak alur masih prototipe: hardcoded secret ConvertApi, route duplikat, path preview/download tidak konsisten, email payload tidak tepat, ZIP extract stub, restore recycle bin bug, config/constants.php direferensikan tapi tidak ada.
- OCR/search/preview/versioning/workflow belum menjadi flow DMS end-to-end yang aman dan konsisten.
2) Target “seperti Folderit” (To-Be)
Fokus kapabilitas Folderit yang dijadikan patokan:
- Core DMS: folder/file aman, preview, versioning, sharing, RBAC granular, access overview.
- Discovery: full-text + OCR search, metadata custom, filter, relasi dokumen.
- Workflow & compliance: approval/review/acknowledgement/e-sign, template/trigger, reminder, numbering, retention, ringkasan workflow.
- Operasional: audit trail lengkap, dashboard/reporting, notifikasi/watch, email-to-folder.
- Ekstensi: eForms/records, M365/DocuSign/SSO/API/webhook, watermark, document generation, mobile/sync (lanjutan).
3) Gap Analysis (komprehensif)
Area	Kondisi Docsys	Target Folderit-like	Gap	Prioritas
Auth & RBAC	Login Breeze ada; Spatie terpasang tapi belum enforced	RBAC granular (preview/upload/download/edit/manage), group/user, inherit/override per folder-file	Besar	P0
Struktur dokumen	Folder tree + file + attachment ada	Browser DMS matang: breadcrumb, list/grid, sort/filter, bulk action, move/copy, related docs/URL items	Sedang-Besar	P0/P1
Upload/Storage	Upload lokal publik; nama/path handling belum konsisten	Storage service aman (UUID key), validasi tipe/ukuran, drag-drop, resumable/chunk (opsional), S3-ready	Besar	P0
Preview/Viewer	Preview file langsung/konversi JPG parsial	Previewer aman multi-format (PDF/image/office), watermark-ready, no direct-path leak	Besar	P1
Versioning	Attachments sebagai versi manual	Version history jelas (current version, restore/download/compare metadata, audit)	Sedang	P1
Sharing publik/internal	FileShare link/email dasar	Link token aman, expiry, revoke, role preview/download/upload, access log, external access overview	Sedang-Besar	P0/P1
Metadata	Tabel metadata generik ada	Metadata schema (field type, required, scope folder/doctype, dropdown), form + filter + kolom	Besar	P1
Search/OCR	Search Livewire ada; OCR/PDF.co/LaraOCR parsial	Index full-text + OCR async, filter metadata/tanggal/tipe/uploader, relevance, permission-aware	Besar	P1/P2
Workflow	Approval folder/file dasar	Workflow engine (template, multi-step serial/parallel, approval/review/ack/e-sign, SLA/due, summary)	Besar	P1/P2
E-sign	Jejak eksperimen (AirSlate/FPDI/TCPDF)	E-sign flow terintegrasi + bukti audit + status dokumen (internal/DocuSign adapter)	Besar	P2
Audit & reporting	Activity dasar	Audit trail lengkap (who/when/what/ip/context), export, dashboard admin/user, report	Sedang-Besar	P1
Retention & numbering	Field active_until/sebagian	Policy engine retensi + numbering rule per folder/tipe + scheduler/log	Sedang	P2
Notifikasi/reminder	Email terbatas	In-app notification center, watch file/folder, reminder due task/retention	Sedang	P2
Admin/settings	Halaman ada tapi sebagian belum efektif	Org settings, password policy enforcement, 2FA/SSO, branding, storage/security policy	Sedang-Besar	P2/P3
Integrasi/API	Belum ada API publik jelas	REST API + webhook + M365/Outlook/DocuSign/SSO; event/audit hooks	Besar	P3
UX/UI	Metronic campuran, ada view legacy	UX DMS sederhana ala Folderit: clean file browser, side panel, context actions, empty/loading states	Sedang	P0-P2
Kualitas teknis	Logic besar di Livewire, bug/stub, secret hardcoded	Service layer, jobs, policies, tests, observability, migration aman	Besar	P0
4) Rencana Penyesuaian Komprehensif
Fase 0 — Fondasi, keamanan, dan stabilisasi (P0, wajib dulu)
Tujuan: membuat core yang aman untuk dikembangkan.
- Stabilisasi bug kritis: perbaiki route duplikat share, download/preview path (pakai attachment current version), email share/approval payload, ZIP flow, recycle restore, konsistensi nama/ext/size.
- Security hardening: pindahkan semua secret ke .env/config (ConvertApi/PDF.co dll), hapus hardcoded credential, validasi upload (mime/size), sanitasi nama file, akses file via controller policy (bukan path publik langsung).
- RBAC dasar enforced: definisi role/permission (admin/manager/contributor/viewer), Policy/Gate untuk Folder/File/Share/Workflow/User, middleware route admin.
- Refactor arsitektur: pecah logic besar Livewire ke service/action (DocumentService, FolderService, ShareService, WorkflowService, AuditService, PreviewService).
- Audit event konsisten: semua aksi (view/download/upload/rename/move/share/approve/restore) tercatat.
- Storage abstraction: disk abstraction (local now, S3-ready), metadata file internal UUID key; simpan original filename terpisah.
- Data model cleanup: tentukan “current version” (field pointer atau rule latest attachment tunggal), indeks DB, FK/UUID konsistensi.
Perubahan skema (usulan)
- Tambah/rapikan: files.current_attachment_id, attachments.version_no/checksum/mime/original_name/created_by, activities (event_type, subject_type/id, ip, user_agent, metadata_json), indeks pencarian.
- Normalisasi sharing: share_links (token_hash, resource_type/id, permission, expires_at, password_hash optional, revoked_at, created_by).
File/modul tersentuh
- routes/web.php, app/Http/Controllers/FileController.php, EmailController.php, app/Livewire/Folder/Index.php, app/Livewire/File/Index.php, app/Models/*, config/services.php/.env.example, database/migrations/*, app/Policies/* (baru), app/Services/* (baru).
Acceptance criteria
- Semua akses file/folder lewat authorization check.
- Tidak ada secret hardcoded.
- Upload/download/preview/restore bekerja konsisten untuk versi file.
- Audit log tercatat untuk aksi utama.
Fase 1 — Core DMS “Folderit-like” MVP (P0-P1)
Tujuan: pengalaman DMS harian yang usable.
- File browser UX: breadcrumb, list/grid, pagination, sort, search-in-folder, empty states, context menu, bulk select (download zip/move/delete).
- Operasi dokumen: rename, move/copy, duplicate, delete to recycle bin, restore, detail side panel.
- Versioning matang: daftar versi, upload versi baru, restore, download versi, catatan versi, penanda current.
- Preview aman: viewer PDF/image/office (konversi async), thumbnail, fallback download by permission.
- Sharing & access control: permission per folder/file untuk user/group (inherit + override), share internal, share link (expiry/revoke/role), “Access overview” nyata.
- Metadata v1: definisi field (text/number/date/dropdown/boolean), assign ke folder/tipe dokumen, input saat upload/edit, tampil di detail/list.
- Search v1: nama/konten OCR/metadata/uploader/tanggal/tipe/ext; permission-aware; filter UI.
- OCR/indexing async: job ekstraksi teks saat upload (PDF/image/office), simpan teks terindeks.
Perubahan skema (usulan)
- resource_permissions (permissionable morph, subject user/group, ability, inherited_from nullable).
- metadata_definitions, metadata_values (atau refactor metadatas menjadi value + definition_id).
- document_texts / search_index (file_id, attachment_id, content_text, ocr_status, language).
- document_relations (source_file_id, related_file_id/type).
- notifications dasar (opsional mulai fase ini).
File/modul tersentuh
- app/Livewire/Folder/*, app/Livewire/File/*, resources/views/livewire/*, app/Models/Metadata*.php, app/Services/Search/*, app/Jobs/ExtractDocumentText.php, app/Jobs/GeneratePreview.php, app/Policies/*.
Acceptance criteria
- User hanya melihat/aksi dokumen sesuai izin.
- Share link bisa dibatasi waktu/role dan dicabut.
- Pencarian menemukan dokumen berdasarkan nama/metadata/teks OCR (dokumen yang diproses).
- Version history bisa diaudit dan direstore.
Fase 2 — Workflow, compliance, otomasi (P1-P2)
Tujuan: mendekati nilai utama Folderit untuk kontrol dokumen.
- Workflow engine: template + instance + steps + tasks; tipe step approval/review/acknowledgement; serial/parallel; assignee user/group/email; due date; komentar/keputusan; ringkasan.
- Task center: “My tasks”, pending/sent/completed, approve/reject/ack dari UI.
- Trigger otomatis: jalankan workflow saat file masuk folder / status berubah.
- Reminder: due date workflow/review/retention, email + in-app.
- Retention policy: rule per folder/file, action archive/delete/review, scheduler + log eksekusi.
- Document numbering: rule per folder/tipe (prefix/date/counter/metadata), auto-assign saat upload/create.
- Audit & reporting: dashboard admin (pending workflow, due/overdue, storage, access), export CSV/PDF.
- Watch/notifications: subscribe file/folder, notifikasi event relevan.
Perubahan skema (usulan)
- workflow_templates, workflow_template_steps, workflows, workflow_steps, workflow_tasks, workflow_actions/comments.
- reminders, watchers, notifications.
- retention_policies, retention_runs/logs.
- numbering_rules, numbering_counters.
File/modul tersentuh
- app/Services/Workflow/*, app/Livewire/Workflow/* (baru), app/Livewire/Dashboard.php, app/Console/* (scheduler), app/Jobs/*, app/Mail/*, resources/views/livewire/*.
Acceptance criteria
- Workflow approval/ack bisa berjalan end-to-end dengan due date dan jejak keputusan.
- Retention/numbering berjalan otomatis sesuai rule.
- Admin bisa melihat laporan/audit dan export.
Fase 3 — Fitur lanjutan (P2-P3)
Tujuan: parity fitur Folderit yang lebih advanced.
- E-sign: internal signing sederhana (sertifikat/stamp/audit) atau adapter DocuSign; pilih satu dulu.
- E-forms/records: form builder sederhana, submission sebagai record terstruktur + file/export PDF + workflow.
- Email-to-folder: alamat inbound per folder, parsing lampiran + metadata email.
- Document generation: template ODT/DOCX -> PDF dari metadata/eForm.
- SSO/2FA/password policy enforcement: Entra/Google SSO, 2FA TOTP, policy benar-benar divalidasi.
- Watermark & URL items: watermark dinamis preview/download; simpan URL sebagai item.
Perubahan skema (usulan)
- forms/form_fields/form_submissions, signature_requests/signatures, inbound_email_addresses/messages, document_templates/generated_documents.
Fase 4 — Scale & product maturity (P3)
- REST API + webhook + API keys/scopes, rate limit, audit API.
- Multi-workspace/branch (jika butuh), storage S3/MinIO, antivirus scan, queue scaling.
- Mobile/PWA/Desktop sync (setelah API stabil).
- Observability, backup/restore runbook, hardening compliance.
5) Backlog sprint usulan (MVP realistis, 8 sprint)
Asumsi 1 tim kecil (2-4 dev). Bisa dipadatkan/diperlebar.
Sprint	Fokus	Output utama
1	Fase 0a stabilisasi	Bugfix route/download/preview/share/email; hapus hardcoded secret; config service; baseline test
2	Fase 0b security/RBAC	Policy/Gate, role-permission seed, route protection, audit service, storage service
3	Fase 1a browser dokumen	Folder/file browser rapi, rename/move/copy/delete/restore, pagination/sort, side panel
4	Fase 1b versioning+preview	Version model konsisten, restore/download versi, previewer aman, konversi async
5	Fase 1c sharing+access	Resource permission UI, share link aman (expiry/revoke/role), access overview
6	Fase 1d metadata+search	Metadata definition/value, upload/edit form, filter & search permission-aware
7	Fase 1e OCR+notifications dasar	OCR/index job, status indexing, notification/task dasar
8	Fase 2a workflow MVP	Approval/review/ack template sederhana, task inbox, due date, email notif, ringkasan
Definisi MVP (disarankan): selesai sampai Sprint 6-8 = “Docsys versi Folderit-lite” (layak dipakai internal/klien awal).
6) Prioritas implementasi (jika resource terbatas)
1. P0: security + RBAC + storage/preview/download benar + audit.
2. P0/P1: UX browser dokumen + sharing/link access control.
3. P1: metadata schema + search/OCR async.
4. P1/P2: workflow approval/ack + task center.
5. P2: retention, numbering, reminder/watch, dashboard laporan.
6. P3: e-sign advanced, eForm, SSO, API/webhook, sync/mobile.
7) Risiko & keputusan kunci (perlu dikunci)
- Scope: mau “mirip UI/flow Folderit” atau “parity fitur penuh”? (sangat memengaruhi biaya).
- Deployment: single-tenant internal dulu atau multi-tenant/SaaS.
- Storage: local/NAS dulu vs langsung S3-compatible.
- Preview/OCR engine: LibreOffice+Gotenberg/Imagick (self-host) vs layanan API (biaya/akurasi/privasi).
- E-sign: internal sederhana vs DocuSign (legal/biaya/integrasi).
- Permission model: inherit+override ala folder tree (lebih kompleks tapi sesuai ekspektasi DMS).
- Migrasi data existing: mapping attachments lama ke aturan version/current version dan metadata lama ke schema baru.
8) Rekomendasi langkah mulai (praktis)
1. Kunci scope MVP: Fase 0 + Fase 1 + Workflow approval/ack (Fase 2a).
2. Buat backlog issue per modul (DB, policy, service, Livewire UI, test).
3. Mulai dari Sprint 1-2 (fondasi/security) sebelum menambah fitur baru.
4. Setelah fondasi aman, lanjutkan modul berurutan: Permission/Sharing -> Versioning/Preview -> Metadata/Search/OCR -> Workflow.
Jika Anda mau, saya bisa lanjutkan (masih mode plan, tanpa ubah code) dengan memecah ini menjadi backlog tiket yang lebih teknis: daftar migration/tabel per fase, endpoint/Livewire component yang diubah, dan urutan eksekusi per sprint.


Checklist Dev Docsys → Folderit-like
Referensi target: fitur/pricing Folderit. Video YouTube tidak bisa dianalisis langsung dari environment ini; jika ada flow spesifik dari video, tambahkan sebagai item baru di fase terkait.
F0 — Keputusan Awal (kunci sebelum coding)
- ☐ F0-01 Kunci scope MVP: Fase 0 + Fase 1 + Workflow approval/ack sederhana (Fase 2A).
- ☐ F0-02 Kunci model deployment: single-tenant dulu / multi-tenant-branch.
- ☐ F0-03 Kunci storage: local/public dulu atau langsung S3-compatible (MinIO/S3).
- ☐ F0-04 Kunci engine preview/OCR: self-host (LibreOffice/Gotenberg/Tesseract) atau API pihak ketiga.
- ☐ F0-05 Kunci model e-sign MVP: internal sederhana atau integrasi DocuSign.
- ☐ F0-06 Kunci aturan permission: inherit dari folder + override per file/folder (ala DMS).
- ☐ F0-07 Siapkan environment dev (.env, DB, queue, mail, storage link) dan pastikan php artisan migrate + build frontend jalan.
F1 — Fondasi & Stabilisasi (P0)
F1A. Bug kritis & konsistensi
- ☐ F1-01 Rapikan route publik duplikat/tidak konsisten di routes/web.php (duplikat public/public/{id}, penamaan endpoint share/download/preview).
- ☐ F1-02 Perbaiki alur download/preview agar pakai attachment/versi aktif yang benar di app/Http/Controllers/FileController.php dan app/Livewire/File/Index.php (jangan bergantung ke file->name mentah).
- ☐ F1-03 Perbaiki payload email share/approval (subject/body/field duplikat) di app/Http/Controllers/EmailController.php dan template mail terkait.
- ☐ F1-04 Perbaiki/selesaikan flow ZIP upload-extract di app/Livewire/Folder/Index.php (hapus dd, validasi, struktur folder aman) atau nonaktifkan sementara dengan UX jelas.
- ☐ F1-05 Perbaiki restore recycle bin di app/Livewire/RecycleBin.php (variabel/route/relasi tidak valid) dan pastikan restore folder+file+attachment konsisten.
- ☐ F1-06 Perbaiki stub “remove all access” di access overview (app/Livewire/Account/AccessOverviewIndex.php) atau sembunyikan sampai siap.
- ☐ F1-07 Selesaikan referensi config/constants.php yang hilang (buat config atau ganti ke konstanta/enum yang ada).
- ☐ F1-08 Bersihkan debt nyata: route/controller typo namespace (HomeController path), file typo (dasboard.blade.php), view legacy Metronic yang tidak dipakai dari navigasi.
F1B. Security hardening
- ☐ F1-09 Pindahkan semua secret hardcoded ke .env + config/services.php (ConvertApi, PDF.co, API lain) dari FileController.php, File/Index.php, Search.php.
- ☐ F1-10 Hapus credential/URL sensitif hardcoded dan pastikan tidak ada secret di repo/log.
- ☐ F1-11 Validasi upload (mime/size/ext whitelist, nama file aman) di upload folder/file (Folder/Index.php, File/Index.php).
- ☐ F1-12 Standarkan penyimpanan file: nama internal UUID/path aman, simpan nama asli terpisah; jangan pakai nama user untuk path langsung.
- ☐ F1-13 Pastikan akses file tidak bocor via path publik langsung; semua preview/download lewat controller + authorization.
- ☐ F1-14 Tambah proteksi dasar: CSRF tetap aktif, rate limit endpoint publik/share, signed/hashed token untuk share link.
F1C. Arsitektur dasar
- ☐ F1-15 Definisikan aturan “current version” (field pointer atau rule tunggal) untuk File/Attachment.
- ☐ F1-16 Buat service layer awal: DocumentService, FolderService, ShareService, AuditService (pindahkan logic kritis dari Livewire/controller).
- ☐ F1-17 Buat event/audit helper terpadu; catat aksi minimal: upload, download, preview, rename, move, delete, restore, share, approve.
- ☐ F1-18 Rapikan model/relation/fillable/cast (File, Folder, Attachment, FileShare, Activity, Metadata, User) dan tambah index DB yang dibutuhkan.
- ☐ F1-19 Siapkan baseline test (Feature): auth, upload, download, share link, permission denied.
F2 — RBAC & Sharing Aman (P0)
- ☑ F2-01 Definisikan matriks permission (view/preview, download, upload, edit, delete, manage permission, manage workflow, admin).
- ☑ F2-02 Seed role/permission default via Spatie (database/seeders).
- ☑ F2-03 Buat Policy/Gate untuk Folder, File, FileShare, User/UserGroup, Metadata.
- ☑ F2-04 Terapkan authorization di routes (routes/web.php) dan semua aksi Livewire/controller (server-side, bukan hanya hide tombol).
- ☑ F2-05 Implementasi permission per resource (user/group) dengan inherit folder + override item.
- ☑ F2-06 Bangun “Access Overview” fungsional (Account/AccessOverview*): lihat akses user/group/link publik, revoke akses.
- ☑ F2-07 Perbaiki share link: token aman, expiry, role (preview-only/download), revoke, log akses.
- ☑ F2-08 Perbaiki share by email/internal: target user/group, permission jelas, notifikasi email benar.
- ☑ F2-09 Pastikan query listing/search hanya mengembalikan item yang user berhak akses.
F3 — Core DMS UX / Browser Dokumen (P1)
- ☑ F3-01 Rapikan browser folder/file (app/Livewire/Folder/Index.php + view): breadcrumb, list/grid, sort, pagination/lazy load.
- ☑ F3-02 Tambah aksi file/folder: rename, move, copy/duplicate, delete ke recycle bin.
- ☑ F3-03 Tambah bulk action (multi-select): move/delete/download (zip) sesuai permission.
- ☑ F3-04 Buat panel/detail file yang jelas: info, versi, metadata, aktivitas, sharing, status workflow.
- ☑ F3-05 Perbaiki manajemen folder tree (create/rename/move section/folder) dan validasi nama unik per parent.
- ☑ F3-06 Tambah status UI penting: loading, empty state, error state, konfirmasi destructive action.
- ☑ F3-07 Konsistensi branding/naming produk dari “Laravel/DMS” ke identitas Docsys di layout/title (resources/views/livewire/layouts/*, config/app.php).
F4 — Versioning & Preview (P1)
- ☑ F4-01 Formalisasi model versi (attachment = versi): version no, uploader, waktu, ukuran, mime, checksum, catatan.
- ☑ F4-02 Implementasi upload versi baru dengan aturan lock/check-in sederhana (opsional MVP: lock file).
- ☑ F4-03 Implementasi restore/download versi tertentu + audit log.
- ☑ F4-04 Buat preview service seragam untuk PDF/image/office; konversi async via queue/job.
- ☑ F4-05 Sediakan fallback download aman jika preview gagal/tidak didukung.
- ☑ F4-06 Pastikan preview publik (share link) menghormati role preview-only (tanpa download bila dibatasi).
F5 — Metadata, Search, OCR (P1)
- ☐ F5-01 Desain ulang metadata: definisi field (text/number/date/dropdown/boolean), required, scope folder/tipe dokumen.
- ☐ F5-02 Migrasi/kompatibilitas data metadata lama ke struktur baru (tanpa kehilangan data).
- ☐ F5-03 UI metadata: form saat upload/edit, tampil di detail/list, validasi nilai.
- ☐ F5-04 Implementasi search service (permission-aware): nama file/folder, metadata, uploader, tanggal, tipe/ext.
- ☐ F5-05 Implementasi filter UI + sorting + pagination hasil search (app/Livewire/Search.php).
- ☐ F5-06 Implementasi OCR/indexing async saat upload (job queue): ekstrak teks PDF/image/office, simpan index.
- ☐ F5-07 Tampilkan status indexing/OCR dan fallback ketika OCR gagal.
- ☐ F5-08 Tambah index DB/fulltext sesuai engine yang dipilih.
F6 — Workflow, Task, Notifikasi (P1-P2)
- ☐ F6-01 Definisikan workflow MVP: approval/review/acknowledgement (serial dulu, parallel fase lanjut).
- ☐ F6-02 Buat skema workflow: template, instance, step, task/assignee, due date, status, comment/decision.
- ☐ F6-03 UI mulai workflow dari file/folder (pilih template/assignee/due date/resolution rule).
- ☐ F6-04 Buat inbox tugas “My Tasks” (pending/completed) + aksi approve/reject/ack.
- ☐ F6-05 Trigger otomatis: saat file masuk folder tertentu, jalankan template workflow.
- ☐ F6-06 Notifikasi email + in-app untuk assignment, due soon, overdue, selesai.
- ☐ F6-07 Simpan ringkasan workflow (siapa, kapan, keputusan, komentar) dan tampilkan di detail dokumen.
- ☐ F6-08 Tambah audit trail untuk semua event workflow.
F7 — Compliance & Admin Operasional (P2)
- ☐ F7-01 Retention policy: rule per folder/file, action (review/archive/delete), scheduler, log eksekusi.
- ☐ F7-02 Document numbering: rule per folder/tipe (prefix/date/counter/metadata) dan auto-generate.
- ☐ F7-03 Reminder: due date dokumen/workflow/retention (one-time/recurring).
- ☐ F7-04 Watch/subscribe file/folder untuk perubahan penting.
- ☐ F7-05 Dashboard admin fungsional: pending workflow, overdue, storage, aktivitas terbaru, akses publik.
- ☐ F7-06 Export audit/report (CSV/PDF minimal CSV).
- ☐ F7-07 Password policy enforcement nyata saat set/change password (bukan hanya setting tersimpan).
F8 — Fitur Lanjutan (P2-P3, setelah MVP stabil)
- ☐ F8-01 E-sign internal sederhana atau adapter DocuSign (satu jalur dulu).
- ☐ F8-02 E-forms/records: form builder sederhana, submission sebagai record terstruktur.
- ☐ F8-03 Document generation template (DOCX/ODT -> PDF) dari metadata/e-form.
- ☐ F8-04 Email-to-folder import (inbound address per folder).
- ☐ F8-05 SSO (Google/Entra) + 2FA.
- ☐ F8-06 Watermark dinamis preview/download (sesuai permission).
- ☐ F8-07 REST API + webhook + API token scope + audit API access.
- ☐ F8-08 PWA/mobile/Desktop sync (hanya setelah API & permission stabil).
F9 — QA, Rilis, Operasi (berjalan di tiap fase)
- ☐ F9-01 Tambah test Feature untuk flow kritis tiap fase (auth, RBAC, upload/version, share, search, workflow).
- ☐ F9-02 Tambah test permission negatif (user tanpa akses tidak bisa view/download/edit/delete).
- ☐ F9-03 Jalankan pint/lint, test suite, dan build asset sebelum merge (php artisan test, npm run build).
- ☐ F9-04 Siapkan migrasi data/backfill untuk data existing (attachments, metadata, shares, activities).
- ☐ F9-05 Siapkan seed/demo data untuk UAT (folder, user role, sample dokumen, workflow).
- ☐ F9-06 Dokumentasikan setup/runbook di README.md (env, queue, scheduler, storage, OCR/preview dependency).
- ☐ F9-07 Checklist rilis: backup DB/storage, rollback plan, monitoring log error/queue gagal.