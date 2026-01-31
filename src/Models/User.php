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

    public function getUserStats($userId)
    {
        try {
            $stats = [];
            
            // Stories count
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM blog WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $stats['stories_count'] = $stmt->get_result()->fetch_assoc()['count'];
            
            // Followers count
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM follows WHERE followed_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $stats['followers_count'] = $stmt->get_result()->fetch_assoc()['count'];
            
            // Following count
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM follows WHERE follower_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $stats['following_count'] = $stmt->get_result()->fetch_assoc()['count'];
            
            return $stats;
        } catch (\Exception $e) {
             return ['stories_count' => 0, 'followers_count' => 0, 'following_count' => 0];
        }
    }

    public function findByUsername(string $username)
    {
        try {
            // Include followers count and following count
            $query = "SELECT u.*, 
                    (SELECT COUNT(*) FROM follows WHERE followed_id = u.id) as followers_count,
                    (SELECT COUNT(*) FROM follows WHERE follower_id = u.id) as following_count
                    FROM user u WHERE u.username = ?";
            $stmt = $this->conn->prepare($query);
            
            if (!$stmt) {
                 throw new ModelException("Prepare failed: " . $this->conn->error);
            }

            $stmt->bind_param("s", $username);
            
            if (!$stmt->execute()) {
                throw new ModelException("Execution failed: " . $stmt->error);
            }
            
            $result = $stmt->get_result();
            return $result->fetch_assoc();
        } catch (\Exception $e) {
            throw new ModelException("Error searching user: " . $e->getMessage());
        }
    }

    public function toggleFollow($followerId, $followedId)
    {
        try {
            if ($followerId == $followedId) {
                return false; // Cannot follow oneself
            }
            
            $isFollowing = false;
            
            if ($this->isFollowing($followerId, $followedId)) {
                // Unfollow
                $stmt = $this->conn->prepare("DELETE FROM follows WHERE follower_id = ? AND followed_id = ?");
                $stmt->bind_param("ii", $followerId, $followedId);
                $stmt->execute();
                $isFollowing = false;
            } else {
                // Follow
                $stmt = $this->conn->prepare("INSERT INTO follows (follower_id, followed_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $followerId, $followedId);
                $stmt->execute();
                $isFollowing = true;
            }
            
            // Get new follower count for the followed user
            $countStmt = $this->conn->prepare("SELECT COUNT(*) as count FROM follows WHERE followed_id = ?");
            $countStmt->bind_param("i", $followedId);
            $countStmt->execute();
            $count = $countStmt->get_result()->fetch_assoc()['count'];
            
            return ['is_following' => $isFollowing, 'followers_count' => $count];
        } catch (\Exception $e) {
            throw new ModelException("Error toggling follow: " . $e->getMessage());
        }
    }

    public function isFollowing($followerId, $followedId)
    {
        try {
            $check = $this->conn->prepare("SELECT id FROM follows WHERE follower_id = ? AND followed_id = ?");
            $check->bind_param("ii", $followerId, $followedId);
            $check->execute();
            return $check->get_result()->num_rows > 0;
        } catch (\Exception $e) {
            return false;
        }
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
            $fields = [];
            $types = "";
            $values = [];
            
            if (isset($data['username'])) {
                $fields[] = "username=?";
                $types .= "s";
                $values[] = $data['username'];
            }
             if (isset($data['email'])) {
                $fields[] = "email=?";
                $types .= "s";
                $values[] = $data['email'];
            }
             if (isset($data['password'])) {
                $fields[] = "password=?";
                $types .= "s";
                $values[] = $data['password'];
            }
             if (isset($data['bio'])) {
                $fields[] = "bio=?";
                $types .= "s";
                $values[] = $data['bio'];
            }
            
            if (empty($fields)) {
                 return $this->read($id);
            }
            
            $updateQuery = "UPDATE user SET " . implode(", ", $fields) . " WHERE id=?";
            $types .= "i";
            $values[] = $id;
            
            $prepStmt = $this->conn->prepare($updateQuery);
            $prepStmt->bind_param($types, ...$values);

            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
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
}
