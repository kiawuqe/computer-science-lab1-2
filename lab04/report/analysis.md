# Анализ учебного набора данных с помощью SQL

**Вариант 5**, номер 15 в списке. Формула `((15 − 1) % 10) + 1` даёт 5.

## 1. Описание набора данных

Использован [учебный файл dataset.sqlite](https://github.com/vasilevIT/computer-science/blob/main/lab4/datasets/dataset.sqlite) из шага 1 задания. Запросы выполнены в SandboxSQL, результаты дополнительно сверены локально в SQLite на том же файле.

| Таблица | Назначение | Основные поля |
| --- | --- | --- |
| `groups` | Учебные группы | `id`, `group_name`, `study_year` |
| `students` | Студенты | `id`, `full_name`, `group_id`, `admission_year` |
| `teachers` | Преподаватели | `id`, `full_name`, `department` |
| `courses` | Учебные курсы | `id`, `course_name`, `hours`, `teacher_id` |
| `enrollments` | Записи на курсы | `id`, `student_id`, `course_id`, `enrolled_at`, `status` |
| `results` | Итоговые оценки | `id`, `enrollment_id`, `score`, `completed_at` |

В каждой таблице `id` — первичный ключ (`INTEGER PRIMARY KEY`). Связи по внешним ключам:

| Поле | Ссылается на | Кратность |
| --- | --- | --- |
| `students.group_id` | `groups.id` | Одна группа → много студентов |
| `courses.teacher_id` | `teachers.id` | Один преподаватель → много курсов |
| `enrollments.student_id` | `students.id` | Один студент → много записей |
| `enrollments.course_id` | `courses.id` | Один курс → много записей |
| `results.enrollment_id` | `enrollments.id` | Одна запись → ноль или одна оценка |

`enrollments` связывает студентов с курсами. Пара `student_id, course_id` уникальна, поэтому в этой базе хранится максимум одна запись для конкретного студента на конкретный курс. Уникальность `results.enrollment_id` ограничивает число итоговых оценок на запись. `score` — целый балл от 0 до 100.


### Контроль количества строк

```sql
SELECT 'groups' AS table_name, COUNT(*) AS row_count FROM groups
UNION ALL SELECT 'students', COUNT(*) FROM students
UNION ALL SELECT 'teachers', COUNT(*) FROM teachers
UNION ALL SELECT 'courses', COUNT(*) FROM courses
UNION ALL SELECT 'enrollments', COUNT(*) FROM enrollments
UNION ALL SELECT 'results', COUNT(*) FROM results;
```

| `table_name` | `row_count` |
| --- | --- |
| groups | 12 |
| students | 240 |
| teachers | 15 |
| courses | 30 |
| enrollments | 1000 |
| results | 850 |

![Контроль количества строк — результат в SandboxSQL](../images/step01_counts.jpg)

Числа совпали с заданием для всех шести таблиц.

### Просмотр записей всех таблиц

```sql
SELECT 'groups' AS table_name, id, group_name AS sample_value
FROM groups WHERE id = (SELECT MIN(id) FROM groups)
UNION ALL SELECT 'students', id, full_name FROM students WHERE id = (SELECT MIN(id) FROM students)
UNION ALL SELECT 'teachers', id, full_name FROM teachers WHERE id = (SELECT MIN(id) FROM teachers)
UNION ALL SELECT 'courses', id, course_name FROM courses WHERE id = (SELECT MIN(id) FROM courses)
UNION ALL SELECT 'enrollments', id, status FROM enrollments WHERE id = (SELECT MIN(id) FROM enrollments)
UNION ALL SELECT 'results', id, CAST(score AS TEXT) FROM results WHERE id = (SELECT MIN(id) FROM results);
```

| `table_name` | `id` | `sample_value` |
| --- | --- | --- |
| groups | 1 | ИВТ-01 |
| students | 1 | Иванов Александр |
| teachers | 1 | Преподаватель 01 |
| courses | 1 | Основы программирования |
| enrollments | 1 | completed |
| results | 1 | 73 |

![Просмотр записей всех таблиц — результат в SandboxSQL](../images/step02_preview.jpg)

Из каждой таблицы выведен один пример с минимальным `id`. По примерам видно, какие данные хранятся в справочниках, записях и оценках.

### Структура таблицы записей

```sql
SELECT * FROM pragma_table_info('enrollments') ORDER BY cid;
```

| `cid` | `name` | `type` | `notnull` | `dflt_value` | `pk` |
| --- | --- | --- | --- | --- | --- |
| 0 | id | INTEGER | 0 | `NULL` | 1 |
| 1 | student_id | INTEGER | 1 | `NULL` | 0 |
| 2 | course_id | INTEGER | 1 | `NULL` | 0 |
| 3 | enrolled_at | TEXT | 1 | `NULL` | 0 |
| 4 | status | TEXT | 1 | `NULL` | 0 |

![Структура таблицы записей — результат в SandboxSQL](../images/step02_schema.jpg)

`pragma_table_info` показывает поля, типы и признак первичного ключа. `id` имеет `pk = 1`, а `student_id` и `course_id` обязательны. Ссылки этих полей проверены по определению таблицы SQLite.

## 2. Аналитические вопросы

| № | Вопрос | Таблицы | Показатель или результат |
| --- | --- | --- | --- |
| 1 | Какие курсы длятся не менее 60 часов? | `courses` | Названия и продолжительность |
| 2 | Кто попадает в первые десять строк при сортировке поступивших в 2025 году по имени в каталоге? | `students` | Десять ФИО в порядке `full_name` |
| 3 | Какова минимальная, максимальная, средняя и суммарная длительность курсов? | `courses` | Четыре показателя часов |
| 4 | Как распределяются все записи по статусам и какие статусы превышают порог 100? | `enrollments` | Общее количество, число по статусам и группы после `HAVING` |
| 5 | Как связаны студенты с группами, а курсы с преподавателями, и все ли преподаватели представлены после объединения? | `students`, `groups`, `courses`, `teachers` | Связанные записи и число уникальных преподавателей |
| 6 | Встречаются ли недопустимые оценки и оценки без записи на курс? | `results`, `enrollments` | Число нарушений каждого вида |
| 7 | Какие курсы отличаются наибольшим разбросом оценок (MAX(score) − MIN(score))? | `courses`, `enrollments`, `results` | Разброс, минимальный и максимальный баллы, количество оценок |

## 3. Фильтрация и сортировка


### Курсы длительностью от 60 часов

```sql
SELECT id, course_name, hours
FROM courses
WHERE hours >= 60
ORDER BY hours DESC, course_name, id;
```

| `id` | `course_name` | `hours` |
| --- | --- | --- |
| 5 | Компьютерные сети | 84 |
| 23 | Мобильная разработка | 84 |
| 17 | Облачные технологии | 84 |
| 29 | Проектный практикум | 84 |
| 11 | Разработка API | 84 |
| 22 | SQL-практикум | 72 |
| 4 | Алгоритмы | 72 |
| 16 | Инженерия требований | 72 |

Показаны первые 8 строк из 15.

![Курсы длительностью от 60 часов — результат в SandboxSQL](../images/step03_courses.jpg)

Условию соответствуют 15 из 30 курсов. Первые пять длятся по 84 часа. При одинаковой длительности используется порядок по названию.

### Первые десять поступивших в 2025 году

```sql
SELECT id, full_name, admission_year
FROM students
WHERE admission_year = 2025
ORDER BY full_name COLLATE BINARY, id
LIMIT 10;
```

| `id` | `full_name` | `admission_year` |
| --- | --- | --- |
| 136 | Васильев Алина | 2025 |
| 124 | Васильев Анна | 2025 |
| 140 | Васильев Ксения | 2025 |
| 128 | Васильев Ольга | 2025 |
| 132 | Васильев София | 2025 |
| 16 | Иванов Алина | 2025 |
| 4 | Иванов Анна | 2025 |
| 20 | Иванов Ксения | 2025 |
| 8 | Иванов Ольга | 2025 |
| 12 | Иванов София | 2025 |

![Первые десять поступивших в 2025 году — результат в SandboxSQL](../images/step03_students.jpg)

После фильтра по году вывод упорядочен по `full_name`. `id` разрешает совпадения ФИО, а `LIMIT 10` ограничивает число строк.

## 4. Агрегирование и группировка

### Общее количество записей на курсы

```sql
SELECT COUNT(*) AS total_enrollments
FROM enrollments;
```

| `total_enrollments` |
| --- |
| 1000 |

![Общее количество записей на курсы — результат в SandboxSQL](../images/step04_count.jpg)

`COUNT(*)` посчитал все 1000 записей независимо от статуса.

### Минимальная, максимальная, средняя и суммарная длительность

```sql
SELECT MIN(hours) AS min_hours,
       MAX(hours) AS max_hours,
       ROUND(AVG(hours), 2) AS avg_hours,
       SUM(hours) AS total_hours
FROM courses;
```

| `min_hours` | `max_hours` | `avg_hours` | `total_hours` |
| --- | --- | --- | --- |
| 24 | 84 | 54 | 1620 |

![Минимальная, максимальная, средняя и суммарная длительность — результат в SandboxSQL](../images/step04_hours.jpg)

Длительность 30 курсов составляет от 24 до 84 часов, средняя — 54 часа, сумма — 1620 часов.

### Распределение записей по статусам

```sql
SELECT status, COUNT(*) AS total
FROM enrollments
GROUP BY status
ORDER BY total DESC, status;
```

| `status` | `total` |
| --- | --- |
| completed | 850 |
| active | 100 |
| cancelled | 50 |

![Распределение записей по статусам — результат в SandboxSQL](../images/step04_status.jpg)

Сумма по трём статусам совпадает с общим количеством записей: 850 + 100 + 50 = 1000.

### Статусы, у которых более 100 записей

```sql
SELECT status, COUNT(*) AS total
FROM enrollments
GROUP BY status
HAVING COUNT(*) > 100
ORDER BY total DESC, status;
```

| `status` | `total` |
| --- | --- |
| completed | 850 |

![Статусы, у которых более 100 записей — результат в SandboxSQL](../images/step04_having.jpg)

Условию удовлетворяет только `completed`. Статус `active` имеет ровно 100 записей. `WHERE` отбирает исходные строки до вычислений, а `HAVING` применён к количествам после `GROUP BY`.

## 5. Анализ связанных таблиц

### Первые десять студентов и их группы

```sql
SELECT s.id, s.full_name, g.group_name
FROM students AS s
INNER JOIN groups AS g ON g.id = s.group_id
ORDER BY s.id
LIMIT 10;
```

| `id` | `full_name` | `group_name` |
| --- | --- | --- |
| 1 | Иванов Александр | ИВТ-01 |
| 2 | Иванов Мария | ИВТ-02 |
| 3 | Иванов Иван | ИВТ-03 |
| 4 | Иванов Анна | ИВТ-04 |
| 5 | Иванов Дмитрий | ИВТ-05 |
| 6 | Иванов Елена | ИВТ-06 |
| 7 | Иванов Павел | ИВТ-07 |
| 8 | Иванов Ольга | ИВТ-08 |
| 9 | Иванов Артём | ИВТ-09 |
| 10 | Иванов Дарья | ИВТ-10 |

![Первые десять студентов и их группы — результат в SandboxSQL](../images/step05_students.jpg)

`INNER JOIN` нашёл группы для всех десяти выведенных студентов.

### Первые десять курсов и их преподаватели

```sql
SELECT c.id, c.course_name, t.full_name AS teacher_name
FROM courses AS c
INNER JOIN teachers AS t ON t.id = c.teacher_id
ORDER BY c.id
LIMIT 10;
```

| `id` | `course_name` | `teacher_name` |
| --- | --- | --- |
| 1 | Основы программирования | Преподаватель 01 |
| 2 | Базы данных | Преподаватель 02 |
| 3 | Веб-разработка | Преподаватель 03 |
| 4 | Алгоритмы | Преподаватель 04 |
| 5 | Компьютерные сети | Преподаватель 05 |
| 6 | Операционные системы | Преподаватель 06 |
| 7 | Дискретная математика | Преподаватель 07 |
| 8 | Математический анализ | Преподаватель 08 |
| 9 | Теория вероятностей | Преподаватель 09 |
| 10 | Информационная безопасность | Преподаватель 10 |

![Первые десять курсов и их преподаватели — результат в SandboxSQL](../images/step05_courses.jpg)

Для первых десяти курсов по `id` найдены назначенные преподаватели.

### Преподаватели и их курсы

```sql
SELECT t.id AS teacher_id, t.full_name AS teacher_name,
       c.id AS course_id, c.course_name
FROM teachers AS t
LEFT JOIN courses AS c ON c.teacher_id = t.id
ORDER BY t.id, c.id;
```

| `teacher_id` | `teacher_name` | `course_id` | `course_name` |
| --- | --- | --- | --- |
| 1 | Преподаватель 01 | 1 | Основы программирования |
| 1 | Преподаватель 01 | 16 | Инженерия требований |
| 2 | Преподаватель 02 | 2 | Базы данных |
| 2 | Преподаватель 02 | 17 | Облачные технологии |
| 3 | Преподаватель 03 | 3 | Веб-разработка |
| 3 | Преподаватель 03 | 18 | Архитектура ПО |
| 4 | Преподаватель 04 | 4 | Алгоритмы |
| 4 | Преподаватель 04 | 19 | Управление проектами |

Показаны первые 8 строк из 30.

![Преподаватели и их курсы — результат в SandboxSQL](../images/step05_teachers.jpg)

`LEFT JOIN` оставляет преподавателя в результате, даже если его курс отсутствует. В данной базе все преподаватели ведут курсы, поэтому `NULL` в столбце курса не встретился.

### Проверка охвата преподавателей

```sql
SELECT COUNT(*) AS join_rows,
       COUNT(DISTINCT t.id) AS distinct_teachers,
       COUNT(c.id) AS assigned_courses,
       COUNT(*) - COUNT(c.id) AS teachers_without_courses
FROM teachers AS t
LEFT JOIN courses AS c ON c.teacher_id = t.id;
```

| `join_rows` | `distinct_teachers` | `assigned_courses` | `teachers_without_courses` |
| --- | --- | --- | --- |
| 30 | 15 | 30 | 0 |

![Проверка охвата преподавателей — результат в SandboxSQL](../images/step05_join_check.jpg)

В результате 30 строк, 15 уникальных преподавателей и 30 связанных курсов. Строк больше, чем преподавателей, потому что один преподаватель может встречаться для нескольких курсов. `INNER JOIN` отбрасывает строки без соответствия, а `LEFT JOIN` сохраняет строки левой таблицы.

## 6. Проверка корректности

### Оценки вне допустимого диапазона или без значения

```sql
SELECT COUNT(*) AS invalid_scores
FROM results
WHERE score IS NULL OR score < 0 OR score > 100;
```

| `invalid_scores` |
| --- |
| 0 |

![Оценки вне допустимого диапазона или без значения — результат в SandboxSQL](../images/step06_scores.jpg)

Оценок за пределами 0–100 и оценок со значением `NULL` не обнаружено.

### Оценки без связанной записи на курс

```sql
SELECT COUNT(*) AS orphan_results
FROM results AS r
LEFT JOIN enrollments AS e ON e.id = r.enrollment_id
WHERE e.id IS NULL;
```

| `orphan_results` |
| --- |
| 0 |

![Оценки без связанной записи на курс — результат в SandboxSQL](../images/step06_links.jpg)

У каждой оценки есть соответствующая запись в `enrollments`.

| Проверка | Ожидалось | Получено | Итог |
| --- | --- | --- | --- |
| Строки в `groups`, `students`, `teachers`, `courses`, `enrollments`, `results` | 12 / 240 / 15 / 30 / 1000 / 850 | 12 / 240 / 15 / 30 / 1000 / 850 | Совпало |
| Сумма количеств по статусам | 1000 | 1000 | Совпало |
| Строки в двух ограниченных `INNER JOIN` | 10 и 10 | 10 и 10 | Совпало |
| Уникальные преподаватели после `LEFT JOIN` | 15 | 15 | Совпало |
| Недопустимые оценки | 0 | 0 | Нарушений нет |
| Оценки без записи | 0 | 0 | Нарушений нет |

## 7. Аналитические выводы

**Вопрос варианта 5.** Какие курсы отличаются наибольшим разбросом оценок (MAX(score) − MIN(score))?

Для каждого курса итоговые оценки найдены по цепочке `courses.id → enrollments.course_id`, затем `enrollments.id → results.enrollment_id`. Разброс равен разности максимальной и минимальной оценки. Количество оценок помогает оценить, сколько наблюдений стоит за показателем.


### Ранжирование курсов по разбросу оценок

```sql
SELECT c.id AS course_id, c.course_name,
       COUNT(r.score) AS score_count,
       MIN(r.score) AS min_score, MAX(r.score) AS max_score,
       MAX(r.score) - MIN(r.score) AS score_range
FROM courses AS c
INNER JOIN enrollments AS e ON e.course_id = c.id
INNER JOIN results AS r ON r.enrollment_id = e.id
GROUP BY c.id, c.course_name
ORDER BY score_range DESC, score_count DESC, course_id;
```

| `course_id` | `course_name` | `score_count` | `min_score` | `max_score` | `score_range` |
| --- | --- | --- | --- | --- | --- |
| 8 | Математический анализ | 35 | 30 | 100 | 70 |
| 16 | Инженерия требований | 23 | 33 | 100 | 67 |
| 1 | Основы программирования | 34 | 41 | 100 | 59 |
| 4 | Алгоритмы | 31 | 40 | 99 | 59 |
| 3 | Веб-разработка | 37 | 42 | 100 | 58 |
| 23 | Мобильная разработка | 30 | 42 | 100 | 58 |
| 24 | DevOps | 28 | 42 | 100 | 58 |
| 18 | Архитектура ПО | 26 | 42 | 100 | 58 |

Показаны первые 8 строк из 28.

![Ранжирование курсов по разбросу оценок — результат в SandboxSQL](../images/step07_range.jpg)

Первые два курса отличаются на 3 балла по размаху. У «Основ программирования» и «Алгоритмов» размах одинаковый, 59 баллов. Вторичная сортировка поднимает выше курс с большим числом оценок.

### Независимая проверка крайних значений у лидера

```sql
SELECT *
FROM (
    WITH valid_scores AS (
        SELECT e.course_id, r.score
        FROM enrollments AS e
        INNER JOIN results AS r ON r.enrollment_id = e.id
        WHERE r.score BETWEEN 0 AND 100
    ),
    ranked_scores AS (
        SELECT course_id, score,
               ROW_NUMBER() OVER (PARTITION BY course_id ORDER BY score) AS low_rank,
               ROW_NUMBER() OVER (PARTITION BY course_id ORDER BY score DESC) AS high_rank
        FROM valid_scores
    ),
    extremes AS (
        SELECT lo.course_id, lo.score AS min_score, hi.score AS max_score,
               hi.score - lo.score AS score_range
        FROM ranked_scores AS lo
        INNER JOIN ranked_scores AS hi ON hi.course_id = lo.course_id
        WHERE lo.low_rank = 1 AND hi.high_rank = 1
    ),
    leaders AS (
        SELECT *, DENSE_RANK() OVER (ORDER BY score_range DESC) AS range_rank
        FROM extremes
    )
    SELECT c.course_name, l.min_score, l.max_score, l.score_range,
           COUNT(CASE WHEN v.score = l.min_score THEN 1 END) AS at_minimum,
           COUNT(CASE WHEN v.score = l.max_score THEN 1 END) AS at_maximum
    FROM leaders AS l
    INNER JOIN courses AS c ON c.id = l.course_id
    INNER JOIN valid_scores AS v ON v.course_id = l.course_id
    WHERE l.range_rank = 1
    GROUP BY l.course_id, c.course_name, l.min_score, l.max_score, l.score_range
    ORDER BY l.course_id
);
```

| `course_name` | `min_score` | `max_score` | `score_range` | `at_minimum` | `at_maximum` |
| --- | --- | --- | --- | --- | --- |
| Математический анализ | 30 | 100 | 70 | 1 | 2 |

![Независимая проверка крайних значений у лидера — результат в SandboxSQL](../images/step07_range_check.jpg)

Здесь минимум и максимум выбраны как первые значения в двух сортировках оценок внутри курса. Затем посчитано, сколько раз встретилась каждая граница. 30 баллов встретились один раз, 100 — дважды. При равном максимальном размахе запрос показал бы всех лидеров.

**Ответ по данным.** Наибольший разброс у курса «Математический анализ»: 100 − 30 = **70 баллов** по **35 оценкам**. Ближайший курс — «Инженерия требований»: 100 − 33 = **67 баллов** по **23 оценкам**.

1. «Математический анализ» — единственный лидер по размаху. Независимая проверка вернула один курс и подтвердила его крайние оценки.
2. У «Основ программирования» и «Алгоритмов» одинаковый размах, хотя границы отличаются: 41–100 и 40–99. По одной разности нельзя восстановить границы оценок.
3. Итоговые оценки есть у 28 из 30 курсов. Для двух курсов без оценок размах определить невозможно, поэтому они не попали в рейтинг.

**Ограничение.** Размах зависит от двух крайних наблюдений и не описывает распределение остальных оценок. Курс с большим размахом нельзя по одному этому показателю считать более сложным. Выводы относятся к имеющимся итоговым оценкам учебной базы.
