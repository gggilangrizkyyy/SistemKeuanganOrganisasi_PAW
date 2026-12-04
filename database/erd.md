```mermaid
erDiagram
   roles ||--o{ users : "memiliki"
   users ||--o{ categories : "membuat"
   users ||--o{ transactions : "mencatat (created_by)"
   users ||--o{ transactions : "memverifikasi (verified_by)"
   categories ||--o{ transactions : "mengelompokkan"
   transactions ||--o{ transaction_attachments : "memiliki bukti"
   transactions ||--o{ transaction_audit_logs : "dicatat"
   users ||--o{ transaction_audit_logs : "pelaku"
   users ||--o{ transaction_attachments : "mengunggah"
   roles { bigint id PK
     string name UK }
   users { bigint id PK
     bigint role_id FK
     string email UK }
   categories { bigint id PK
     string name
     string type }
   transactions { bigint id PK
     bigint category_id FK
     decimal amount
     date transaction_date
     string status
     bigint created_by FK
     bigint verified_by FK }
   transaction_attachments { bigint id PK
     bigint transaction_id FK
     string stored_name UK }
   transaction_audit_logs { bigint id PK
     bigint transaction_id FK
     bigint user_id FK
     jsonb old_values
     jsonb new_values }
```
