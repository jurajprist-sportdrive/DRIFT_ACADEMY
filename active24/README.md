# ACTIVE24 – produkčná migrácia
Táto vetva obsahuje len základ MySQL úložiska. Nie je kompletný V3. Neprepínajte DNS a nezlučujte vetvu, kým Netlify publikuje koreň repozitára a PHP backend nie je pripravený.
1. V phpMyAdmin v databáze drift_academy importujte active24/mysql/schema.sql. Vytvorí sa iba tabuľka da_records, ak ešte neexistuje.
2. Od ACTIVE24 získajte overený SHA256 odtlačok SFTP servera (port 22) a uložte do GitHub Actions secret SFTP_HOST_FINGERPRINT.
3. Po dokončení backendu, bezpečnej konfigurácie publikovania a zlúčení vetvy možno manuálne spustiť workflow ACTIVE24 - MySQL ulozisko. Verejný web je v /drift-academy.sk/web (obsahuje pôvodný index.php). Workflow nahrá len knižnicu do /drift-academy.sk/private, mimo verejného webu. Neaktivuje verejné API.
4. Pred migráciou zmrazte zápisy na Netlify a zálohujte údaje; overte počet a zhodu záznamov pred prepnutím.
5. PHP konfigurácia a šifrovacie kľúče patria mimo verejný web a mimo Git. Zálohujte kľúče bezpečne.
