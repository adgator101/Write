<?php

namespace Aaditya\Cms\Models;

use Aaditya\Cms\Exceptions\ModelException;
use Aaditya\Cms\Exceptions\NotFoundException;

class User implements ModelInterface
{
    /** @var \mysqli */
    protected $conn;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    public function loginUser($email, $password)
    {
        try {
            $selectQuery = "SELECT * FROM user WHERE email = ?";
            $prepStmt = $this->conn->prepare($selectQuery);
            $prepStmt->bind_param("s", $email);
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            $result = $prepStmt->get_result();
            if (!$result || $result->num_rows === 0) {
                return false;
            }
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                return $user;
            }
            return false;
        } catch (\Exception $e) {
            throw new ModelException("Error logging in: " . $e->getMessage());
        }
    }

    public function create(array $data)
    {
        try {
            $createQuery = "INSERT INTO user (username, password, email) VALUES (?, ?, ?)";
            $prepStmt = $this->conn->prepare($createQuery);
            $prepStmt->bind_param("sss", $data['username'], $data['password'], $data['email']);

            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            return $prepStmt->insert_id;
        } catch (\Exception $e) {
            throw new ModelException("Error creating user: " . $e->getMessage());
        }
    }

    public function read($id)
    {
        try {
            $selectQuery = "SELECT * FROM user WHERE id = ?";
            $prepStmt = $this->conn->prepare($selectQuery);
            $prepStmt->bind_param("i", $id);

            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }

            $result = $prepStmt->get_result();
            if (!$result) {
                throw new ModelException("Error in getting result: " . $prepStmt->error);
            }

            return $result->fetch_assoc();
        } catch (\Exception $e) {
            throw new ModelException("Error reading user: " . $e->getMessage());
        }
    }

    public function update($id, array $data)
    {
        try {
            $updateQuery = "UPDATE user SET username = ?, password = ?, email = ? WHERE id = ?";
            $prepStmt = $this->conn->prepare($updateQuery);
            $prepStmt->bind_param("sssi", $data['username'], $data['password'], $data['email'], $id);

            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }

            if ($prepStmt->affected_rows === 0) {
                throw new ModelException("No rows updated.");
            }

            // Return updated user data as associative array
            return $this->read($id);
        } catch (\Exception $e) {
            throw new ModelException("Error updating user: " . $e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            $deleteQuery = "DELETE FROM user WHERE id = ?";
            $prepStmt = $this->conn->prepare($deleteQuery);
            $prepStmt->bind_param("i", $id);

            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }

            if ($prepStmt->affected_rows === 0) {
                throw new ModelException("No rows deleted.");
            }

            return true;
        } catch (\Exception $e) {
            throw new ModelException("Error deleting user: " . $e->getMessage());
        }
    }

    public function getAllUsers()
    {
        try {
            $selectQuery = "SELECT id, username, email, created_at FROM user";
            $result = $this->conn->query($selectQuery);
            if (!$result) {
                throw new ModelException("Error in getting result: " . $this->conn->error);
            }
            $users = [];
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
            if (empty($users)) {
                throw new NotFoundException("No users found.");
            }
            return $users;
        } catch (\Exception $e) {
            throw new ModelException("Error reading users: " . $e->getMessage());
        }
    }
    public function emailExists($email)
    {
        $query = "SELECT id FROM user WHERE email = ?";
        $prepStmt = $this->conn->prepare($query);
        $prepStmt->bind_param("s", $email);
        $prepStmt->execute();
        $result = $prepStmt->get_result();
        return $result && $result->num_rows > 0;
    }

    public function getUserStats($userId)
    {
        try {
            $statsQuery = "SELECT 
                (SELECT COUNT(*) FROM blog WHERE user_id = ?) as total_blogs,
                (SELECT COUNT(*) FROM comment WHERE user_id = ?) as total_comments,
                (SELECT COALESCE(SUM(view_count), 0) FROM blog WHERE user_id = ?) as total_views";
            $prepStmt = $this->conn->prepare($statsQuery);
            $prepStmt->bind_param("iii", $userId, $userId, $userId);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            $result = $prepStmt->get_result();
            return $result->fetch_assoc();
        } catch (\Exception $e) {
            // Return default stats if query fails
            return ['total_blogs' => 0, 'total_comments' => 0, 'total_views' => 0];
        }
    }
}
