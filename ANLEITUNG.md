# KI-Kurssuche (ZWEK RAG) -- Anleitung für Lehrende

## Was ist der KI-Kurssuche-Block?

Der Block **KI-Kurssuche** (ZWEK RAG) ist ein Moodle-Block, der eine **KI-gestützte Suche über Ihre Kursinhalte** ermöglicht. Studierende können Fragen in natürlicher Sprache stellen -- z.B. *"Was ist der Unterschied zwischen quantitativer und qualitativer Forschung?"* -- und erhalten eine Antwort, die direkt aus Ihren Kursmaterialien generiert wird. Mit Quellenangaben und Links.

Der Block nutzt dafür **Retrieval Augmented Generation (RAG)**: Er durchsucht zuerst die indexierten Kursinhalte nach relevanten Passagen und lässt dann eine KI daraus eine Antwort formulieren.

---

## Was wird indexiert?

Der Block durchsucht **automatisch** folgende Inhaltstypen in Ihren Kursen:

| Inhaltstyp | Was wird erfasst? |
|---|---|
| **Textseiten** | Der vollständige Seiteninhalt |
| **Bücher** | Alle Kapitel (Titel + Inhalt) |
| **PDF-Dateien** | Extrahierter Text aus hochgeladenen PDFs |
| **Word-Dokumente (.docx)** | Extrahierter Text aus Word-Dateien |
| **PowerPoint (.pptx)** | Extrahierter Text aus allen Folien |
| **Forenbeiträge** | Betreff und Nachrichtentext aller Beiträge |
| **Glossareinträge** | Begriff und Definition |
| **Aktivitätsbeschreibungen** | Die Beschreibung/Einleitung jeder sichtbaren Aktivität |
| **Kursabschnitte** | Abschnittsnamen und -zusammenfassungen |
| **Kursbeschreibung** | Kursname, Kurzname, Zusammenfassung |

Die Indexierung läuft **automatisch jede Nacht** (3:00 Uhr). Neue oder geänderte Inhalte werden beim nächsten Lauf erfasst. Bei Bedarf kann ein Administrator die Indexierung auch manuell anstoßen.

> **Hinweis:** Dateien in Ordner-Aktivitäten, SCORM-Pakete, H5P-Inhalte und Bilder werden derzeit nicht indexiert.

---

## Antwortmodi

Der Block bietet zwei verschiedene Arten, wie Antworten dargestellt werden:

### Kurssuche (Standard)
- Zeigt **strukturierte Ergebnisse** mit Titel, Link und Inhaltsausschnitt
- Studierende können direkt auf die Originalquelle klicken
- Gut geeignet, wenn Studierende das Originalmaterial lesen sollen

### Assistent
- Zeigt die Antwort als **zusammenhängenden Fließtext**
- Die KI fasst die gefundenen Inhalte in eigenen Worten zusammen
- Gut geeignet für schnelle Antworten und Zusammenfassungen

Den Modus können Sie **pro Block-Instanz** einstellen (siehe Einstellungen unten).

---

## LaTeX / Mathematische Formeln

Der Block unterstützt die **Darstellung mathematischer Formeln** in den Antworten, sofern der MathJax-Filter in Moodle aktiviert ist. Wenn Ihre Kursinhalte LaTeX-Formeln enthalten (z.B. `$$E = mc^2$$` oder `\(a^2 + b^2 = c^2\)`), werden diese in der Antwort korrekt gerendert.

Voraussetzung: Ein Administrator muss den MathJax-Filter unter *Website-Administration > Plugins > Filter* aktiviert haben.

---

## Einstellungen

### Globale Einstellungen (nur für Administratoren)

Diese Einstellungen gelten plattformweit und werden unter *Website-Administration > Plugins > Blöcke > ZWEK RAG* konfiguriert.

| Einstellung | Beschreibung | Empfehlung |
|---|---|---|
| **KI-Anbieter** | Welcher KI-Dienst für die Antwortgenerierung genutzt wird: Google Gemini, OpenAI oder Ollama (lokal) | Gemini 2.0 Flash bietet das beste Preis-Leistungs-Verhältnis. Ollama wenn Datenschutz oberste Priorität hat. |
| **Prompt-Optimierung** | Versucht, Nutzeranfragen vor der Verarbeitung zu verbessern (z.B. Stoppwörter entfernen) | Ausgeschaltet lassen -- die Qualität ist ohne Optimierung meist besser |
| **API-Schlüssel** | Zugangsdaten für den gewählten KI-Anbieter | Wird vom Administrator eingerichtet |
| **API-Endpunkt** | Server-Adresse des KI-Anbieters | Standard belassen, nur bei eigener Infrastruktur ändern |
| **Chat-Modell** | Welches KI-Modell für Antworten genutzt wird | Bei Gemini: *2.0 Flash*. Bei OpenAI: *GPT-4o* |
| **Embedding-Modell** | Welches Modell für die Indexierung genutzt wird | Standard belassen |
| **Vektordatenbank** | Wo die Indexdaten gespeichert werden | *Moodle-DB (einfach)* für die meisten Installationen |
| **System-Prompt** | Die Grundanweisung an die KI, wie sie antworten soll | Kann angepasst werden, um Sprache, Stil und Verhalten zu steuern |

#### Analytics-Einstellungen (global)

| Einstellung | Beschreibung | Empfehlung |
|---|---|---|
| **Analyse aktivieren** | Schaltet die anonyme Nutzungsanalyse ein oder aus | Einschalten, um Einblicke in die Nutzung zu erhalten |
| **Aufbewahrungszeitraum** | Wie lange Analysedaten gespeichert werden (30/90/180/365 Tage) | 90 Tage als Standardwert ist für die meisten Fälle sinnvoll |

### Block-Einstellungen (pro Kurs / pro Instanz)

Diese Einstellungen werden über das **Zahnrad-Symbol am Block** vorgenommen und gelten nur für diese eine Block-Instanz.

| Einstellung | Beschreibung | Empfehlung |
|---|---|---|
| **Blocktitel** | Der angezeigte Name des Blocks | z.B. *"KI-Assistent"* oder *"Kurssuche"* |
| **Nur diesen Kurs durchsuchen** | Wenn aktiviert, werden nur Inhalte aus dem aktuellen Kurs durchsucht | **Empfohlen:** Einschalten, damit Studierende nur relevante Ergebnisse erhalten |
| **Antwortmodus** | *Kurssuche* (strukturierte Ergebnisse mit Links) oder *Assistent* (Fließtext) | Je nach Kurskonzept wählen (siehe oben) |
| **Eigener System-Prompt** | Überschreibt den globalen System-Prompt nur für diesen Kurs (nur im Assistent-Modus sichtbar) | Nützlich, um die KI an Ihren Kurs anzupassen, z.B.: *"Antworte auf Deutsch in einfacher Sprache. Du bist Assistent für den Kurs Statistik I."* |
| **Themenfelder** | Kursaktivitäten thematisch gruppieren (nur sichtbar wenn *"Nur diesen Kurs durchsuchen"* aktiviert ist) | Siehe Abschnitt *Themenfelder* unten |

#### Themenfelder

Mit Themenfeldern können Sie Ihre Kursinhalte **thematisch gruppieren**. Studierende sehen dann im Block ein Dropdown-Menü und können gezielt in einem Thema suchen, statt den gesamten Kurs zu durchsuchen.

**Beispiel:** In einem Kurs *Energiewirtschaft* könnten Sie folgende Themen anlegen:
- *Energiesysteme* → zugewiesen: Vorlesungsfolien ESt01, Video ESt01
- *Ressourcen* → zugewiesen: Skript Ressourcen, Übungsblatt 2
- *Klimapolitik* → zugewiesen: Artikel Klimapolitik, Forumsdiskussion

**So richten Sie Themenfelder ein:**

1. Öffnen Sie die Block-Einstellungen (Zahnrad → *Block konfigurieren*)
2. Aktivieren Sie *"Nur diesen Kurs durchsuchen"*
3. Der Abschnitt **"Themenfelder"** erscheint
4. Geben Sie einen **Themennamen** ein (z.B. *"Statistik"*)
5. Wählen Sie unter **"Zugewiesene Aktivitäten"** die Kursaktivitäten aus, die zu diesem Thema gehören (Autocomplete-Suche mit Mehrfachauswahl)
6. Klicken Sie auf **"Themenfeld hinzufügen"** für weitere Themen
7. Speichern

**Hinweise:**
- Studierende sehen ein Dropdown mit *"Alle Themen"* (durchsucht alles) und den von Ihnen definierten Themen
- Wenn ein Thema ausgewählt wird, werden nur Inhalte der zugewiesenen Aktivitäten durchsucht
- Themenfelder ohne zugewiesene Aktivitäten liefern keine Ergebnisse
- Die Themenfelder sind optional -- ohne sie durchsucht der Block wie gewohnt alle Kursinhalte

---

## Nutzungsanalyse (Analytics)

### Was wird erfasst?

Wenn die Analyse vom Administrator aktiviert wurde, werden bei jeder Anfrage **anonyme Statistiken** gespeichert:

| Datenpunkt | Beschreibung |
|---|---|
| Anonymer Nutzer-Hash | Ein verschlüsselter Wert, der zählt, wie viele *verschiedene* Personen den Block nutzen. **Kein Rückschluss auf die Person möglich.** |
| Schlüsselwörter | Die wichtigsten Begriffe aus der Anfrage (z.B. *"embedding, vektor, ähnlichkeit"*) |
| Token-Verbrauch | Wie viele KI-Tokens (Prompt + Antwort) verbraucht wurden |
| Antwortmodus | Ob "Kurssuche" oder "Assistent" genutzt wurde |
| Ergebnisanzahl | Wie viele Treffer zurückgegeben wurden |
| Kurs und Zeitpunkt | In welchem Kurs und wann die Anfrage gestellt wurde |

### Was wird NICHT erfasst?

- **Kein Chat-Verlauf** -- der Text der Anfragen und Antworten wird nicht gespeichert
- **Keine persönlichen Daten** -- keine Namen, keine E-Mail-Adressen, keine Nutzer-IDs
- **Kein Tracking** -- es wird nicht nachverfolgt, welche Person welche Frage gestellt hat

### Wo finde ich die Auswertung?

Wenn Analytics aktiviert ist und Sie im Kurs die Rolle *Trainer/in mit Bearbeitungsrecht* oder *Manager/in* haben, erscheint **unten im Block** ein Link **"Nutzungsanalyse"**. Dieser führt Sie zur Analytics-Seite.

### Was zeigt die Analytics-Seite?

Die Seite zeigt folgende Auswertungen:

1. **Zusammenfassungskarten**
   - Anfragen gesamt
   - Eindeutige Nutzer (basierend auf anonymem Hash)
   - Durchschnittliche Anfragen pro Tag
   - Token-Verbrauch gesamt

2. **Anfragen pro Tag** (Liniendiagramm)
   - Zeigt den Verlauf der Nutzung über die Zeit
   - Hilfreich, um Spitzen (z.B. vor Prüfungen) zu erkennen

3. **Modusverteilung** (Balkendiagramm)
   - Wie oft wird "Kurssuche" vs. "Assistent" genutzt?

4. **Häufigste Suchbegriffe** (Tabelle)
   - Die 20 meistgesuchten Begriffe mit Häufigkeit
   - Zeigt, welche Themen besonders nachgefragt werden
   - Kann Hinweise geben, wo Kursinhalte verbessert oder ergänzt werden sollten

5. **Filter**
   - Zeitraum wählbar: 7, 14, 30, 90, 180 oder 365 Tage
   - Kursfilter (wenn kursübergreifend aufgerufen)

### Typische Nutzungsszenarien für Lehrende

- **Vor Prüfungen:** Sehen, welche Themen besonders häufig gesucht werden -- möglicherweise Hinweis auf Verständnislücken
- **Kursoptimierung:** Wenn bestimmte Begriffe häufig gesucht, aber selten gefunden werden, fehlen vielleicht Inhalte dazu
- **Ressourcenplanung:** Token-Verbrauch überwachen, um Kosten im Blick zu behalten

---

## Den Block zum Kurs hinzufügen

1. Öffnen Sie Ihren Kurs in Moodle
2. Aktivieren Sie den **Bearbeitungsmodus** (Schalter oben rechts)
3. Klicken Sie in der Seitenleiste auf **"Block hinzufügen"**
4. Wählen Sie **"ZWEK RAG"** (bzw. "KI-Kurssuche")
5. Konfigurieren Sie den Block über das **Zahnrad-Symbol**

> **Tipp:** Aktivieren Sie *"Nur diesen Kurs durchsuchen"*, damit Studierende nur Ergebnisse aus Ihrem Kurs erhalten.

---

## Datenschutz

| Aspekt | Umsetzung |
|---|---|
| **Personenbezogene Daten** | Es werden keine personenbezogenen Daten gespeichert. Die Analytics-Funktion nutzt nur anonyme, gehashte Werte. |
| **Chat-Verlauf** | Wird bewusst **nicht** gespeichert. Weder Fragen noch Antworten werden aufgezeichnet. |
| **Datenverarbeitung** | Bei Nutzung von Gemini oder OpenAI werden Anfragen an externe Server gesendet. Bei Ollama bleibt alles lokal. |
| **DSGVO** | Der Block implementiert Moodles Privacy-API als *Null-Provider* -- es gibt keine exportier- oder löschbaren personenbezogenen Daten. |
| **Datenaufbewahrung** | Analytics-Daten werden automatisch nach dem eingestellten Zeitraum gelöscht (Standard: 90 Tage). |

---

## Häufige Fragen

**Muss ich als Lehrende/r etwas tun, damit meine Inhalte durchsucht werden?**
Nein. Sobald der Block im Kurs eingerichtet ist, werden alle unterstützten Inhalte automatisch indexiert (nächster Nacht-Lauf).

**Können Studierende die Analytics-Daten sehen?**
Nein. Nur Personen mit der Rolle *Trainer/in mit Bearbeitungsrecht* oder *Manager/in* haben Zugriff auf die Analytics-Seite.

**Warum findet der Block manche Inhalte nicht?**
Inhalte werden nur indexiert, wenn sie als Text vorliegen. Bilder, Videos, SCORM-Pakete und H5P-Inhalte können nicht durchsucht werden. Außerdem muss die Indexierung nach dem Hochladen neuer Inhalte einmal gelaufen sein (nachts um 3:00 Uhr).

**Kann ich sehen, welche Studierenden welche Fragen gestellt haben?**
Nein, und das ist Absicht. Die Analytics-Funktion speichert nur anonyme Statistiken. Ein Rückschluss auf einzelne Personen ist technisch nicht möglich.

**Kann die KI falsche Antworten geben?**
Ja, das ist möglich. Die KI generiert Antworten auf Basis der Kursinhalte, kann aber gelegentlich Informationen fehlinterpretieren. Der Kurssuche-Modus (mit Quellenlinks) ist hier sicherer als der Assistent-Modus, weil Studierende die Originalquelle prüfen können.

---

## Versionshistorie

| Version | Datum | Änderungen |
|---|---|---|
| v1.1.0-hsd | April 2025 | Basisversion: Gemini, OpenAI, Ollama; PDF-Indexierung; Kurssuche + Assistent-Modus |
| v1.2.0-hsd | März 2026 | Anonyme Nutzungsanalyse (Analytics-Dashboard), DOCX/PPTX-Indexierung, Glossar- und Foren-Indexierung, LaTeX-Rendering im Chat, DSGVO Privacy-Provider, Cleanup-Task |
| v1.3.0-hsd | März 2026 | Kategorie-basierter Chunk-Filter (Block auf Kategorieseiten durchsucht nur Kurse dieser Kategorie + Unterkategorien), erweiterte Quellenanzeige (Kursbereich, Kursname, Dateiname bei PDFs), System-Prompt wird im Search-Modus ausgeblendet |
| v1.4.0-hsd | März 2026 | **Themenfelder**: Kursaktivitäten thematisch gruppieren, Studierende können nach Thema filtern. Autocomplete-Auswahl für Aktivitäten. Eigener System-Prompt pro Block-Instanz. Bugfix: Leere Topics liefern jetzt korrekt keine Ergebnisse statt alle. |

---

## Systemvoraussetzungen

### Moodle

- **Moodle 4.1.3+** (Plugin benötigt Version 2022111800+)
- PostgreSQL oder MariaDB/MySQL als Datenbank

### PHP

- **PHP 8.2** (empfohlen) oder PHP 8.1+
- Erforderliche PHP-Module:

| Modul | Zweck |
|---|---|
| `php-cli` | CLI-Ausführung (Cron, Scheduled Tasks) |
| `php-fpm` | FastCGI Process Manager für Nginx |
| `php-curl` | API-Kommunikation mit KI-Anbietern |
| `php-gd` | Bildverarbeitung (Moodle-Kern) |
| `php-intl` | Internationalisierung |
| `php-ldap` | LDAP-Authentifizierung (optional) |
| `php-mbstring` | Multibyte-String-Verarbeitung (Chunk-Verarbeitung) |
| `php-pgsql` | PostgreSQL-Datenbankanbindung |
| `php-soap` | Webservices (Moodle-Kern) |
| `php-xml` | XML-Verarbeitung (DOCX/PPTX-Textextraktion) |
| `php-zip` | ZIP-Verarbeitung (DOCX/PPTX-Textextraktion) |
| `php-opcache` | Performance-Optimierung |
| `php-redis` | Redis-Session/Cache-Backend (optional) |
| `php-apcu` | APCu-Cache (optional) |
| `php-imagick` | Bildverarbeitung (optional) |

### Systemtools

| Paket | Zweck |
|---|---|
| `poppler-utils` | Stellt `pdftotext` bereit — **zwingend erforderlich** für PDF-Indexierung |
| `ghostscript` | PDF-Rendering (von Moodle genutzt) |
| `terser` | Minifizierung der JavaScript-Dateien (`amd/build/`) |
| `nodejs` / `npm` | Für terser und ggf. Grunt (Moodle-Build-Tools) |

### Webserver

- **Nginx** oder Apache mit PHP-FPM
- HTTPS (TLS-Zertifikat) empfohlen/erforderlich für Produktivbetrieb

### KI-Anbieter (einer davon)

| Anbieter | Voraussetzung |
|---|---|
| **OpenAI** | API-Key von OpenAI oder einem kompatiblen Endpunkt (z.B. KISSKI) |
| **Gemini** | API-Key von Google AI Studio |
| **Ollama** | Lokale oder remote Ollama-Instanz mit Chat- und Embedding-Modell |

---

## Getestete Umgebung (Referenz)

Das Plugin wurde auf folgender Umgebung erfolgreich getestet:

### Server

| Komponente | Getestete Version |
|---|---|
| **Betriebssystem** | Debian 12 |
| **Moodle** | 4.5 / 5.x |
| **Datenbank** | PostgreSQL 15 |
| **Webserver** | Nginx mit PHP-FPM |
| **PHP** | 8.2 |

### KI-Anbindung (Testkonfiguration)

| Einstellung | Wert |
|---|---|
| **Provider** | OpenAI-kompatible API |
| **Chat-Modell** | Über API bereitgestellt |
| **Embedding-Modell** | Über API bereitgestellt |

> **Hinweis:** Es kann jede OpenAI-kompatible API verwendet werden, z.B. KISSKI (NFDI/GWDG), Azure OpenAI, oder ein lokaler vLLM-Endpunkt.
