Integrare 1:1 cu structura existentă

1) Importă SQL-ul:
   database/003_projects_module.sql

2) Copiază fișierele:
   - src/*.php  -> în /src
   - views/projects/* -> în /views/projects
   - views/employees/finance.php -> în /views/employees

3) Deschide index.php și, după require-urile existente, inserează conținutul din:
   patches/projects_routes_snippet.php
   (Poți lipi la finalul secțiunii de rute; folosește view(), Auth, Database deja definite.)

4) Meniu:
   - Adaugă link „Proiecte” către /projects
   - În pagina angajatului, adaugă link către /employees/{id}/finance

Permisiuni:
   - /projects & timesheets: admin, manager, staff
   - finance angajat: admin, finance, manager

CSRF:
   - formularele au <input name="csrf" value="<?= csrf_token() ?>">