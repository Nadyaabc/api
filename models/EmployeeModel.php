<?php

class EmployeeModel {
    private $pdo;
    private $table = 'employees';

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        $stmt = $this->pdo->query("SELECT * FROM {$this->table} ORDER BY id");
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $this->validate($data);

        $stmt = $this->pdo->prepare("
            INSERT INTO {$this->table} (first_name, last_name, position, salary)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['first_name'],
            $data['last_name'],
            $data['position'],
            $data['salary']
        ]);

        return $this->getById($this->pdo->lastInsertId());
    }

    public function update($id, $data) {
        $this->validate($data, true);

        $existing = $this->getById($id);
        if (!$existing) {
            $this->error('Employee not found', 404);
        }

        $fields = [];
        $values = [];
        foreach (['first_name', 'last_name', 'position', 'salary'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }

        if (empty($fields)) {
            $this->error('No data provided', 400);
        }

        $values[] = $id;
        $set = implode(', ', $fields);
        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET $set WHERE id = ?");
        $stmt->execute($values);

        return $this->getById($id);
    }

    public function delete($id) {
        $existing = $this->getById($id);
        if (!$existing) {
            $this->error('Employee not found', 404);
        }

        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return ['message' => 'Employee deleted'];
    }

   private function validate(array $data, bool $is_update = false): void
{
    $required = $is_update ? [] : ['first_name', 'last_name', 'position', 'salary'];
    foreach ($required as $field) {
        if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
            $this->error("Поле '$field' обязательно", 400);
        }
    }

    foreach (['first_name', 'last_name'] as $field) {
        if (isset($data[$field])) {
            $value = trim($data[$field]);
            if ($value === '') {
                $this->error("Поле '$field' не может быть пустым", 400);
            }
            if (mb_strlen($value) > 100) {
                $this->error("Поле '$field' не больше 100 символов", 400);
            }
            if (!preg_match('/^[A-Za-zА-Яа-яЁё\s-]+$/u', $value)) {
                $this->error("Поле '$field' — только буквы, пробелы и дефис", 400);
            }
        }
    }

    if (isset($data['position'])) {
        $value = trim($data['position']);
        if ($value === '') {
            $this->error("Должность не может быть пустой", 400);
        }
        if (mb_strlen($value) > 100) {
            $this->error("Должность не больше 100 символов", 400);
        }
    }
    if (isset($data['salary'])) {
        if (!is_numeric($data['salary'])) {
            $this->error("Зарплата — число", 400);
        }
        $salary = (float)$data['salary'];
        if ($salary < 0) {
            $this->error("Зарплата ≥ 0", 400);
        }
        if ($salary >= 100000000.00) { 
            $this->error("Зарплата до 99 999 999.99", 400);
        }
        $data['salary'] = number_format($salary, 2, '.', '');
    }
}

    private function error($message, $code) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
        exit();
    }
}