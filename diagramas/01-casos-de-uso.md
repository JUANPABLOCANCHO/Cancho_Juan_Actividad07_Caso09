# Casos de uso

```mermaid
flowchart LR
 O[Operador] --> CU01[CU01 Ver expediente]
 O --> CU02[CU02 Enviar solicitud]
 S[Supervisor] --> CU01
 S --> CU03[CU03 Cerrar jornada]
 S --> CU04[CU04 Devolver solicitud]
 A[Auditoría] --> CU01
 A --> CU05[CU05 Consultar resumen]
 A --> CU07[CU07 Exportar CSV]
 CU02 -. incluye .-> CU06[CU06 Verificar permisos]
 CU03 -. incluye .-> CU06
 CU04 -. incluye .-> CU06
 CU07 -. amplía .-> CU05
 CU03 --> M[Con margen]
 CU03 --> C[Aforo completo]
```

Todas las consultas se limitan a la sede de la cuenta. El supervisor no puede confirmar una jornada propia.
