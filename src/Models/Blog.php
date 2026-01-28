<?php

namespace Aaditya\Cms\Models;

use Aaditya\Cms\Exceptions\ModelException;

class Blog implements ModelInterface
{
    /** @var \mysqli */
    protected $conn;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    public function create(array $data)
    {
        try {
            $createQuery = "INSERT INTO blog (title, content, user_id, thumbnail_url) VALUES (?, ?, ?, ?)";
            $prepStmt = $this->conn->prepare($createQuery);
            $prepStmt->bind_param("ssis", $data['title'], $data['content'], $data['user_id'], $data['thumbnail_url']);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            return $prepStmt->insert_id;
        } catch (\Exception $e) {
            throw new ModelException("Error creating blog: " . $e->getMessage());
        }
    }

    public function read($id)
    {
        try {
            $selectQuery = "SELECT blog.*, user.username as author_name FROM blog LEFT JOIN user ON blog.user_id = user.id WHERE blog.id = ?";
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
            throw new ModelException("Error reading blog: " . $e->getMessage());
        }
    }

    public function update($id, array $data)
    {
        try {
            $thumbnail_url = isset($data['thumbnail_url']) ? $data['thumbnail_url'] : '';
            $updateQuery = "UPDATE blog SET title = ?, content = ?, thumbnail_url = ? WHERE id = ?";
            $prepStmt = $this->conn->prepare($updateQuery);
            $prepStmt->bind_param("sssi", $data['title'], $data['content'], $thumbnail_url, $id);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            // Return updated blog data as associative array
            return $this->read($id);
        } catch (\Exception $e) {
            throw new ModelException("Error updating blog: " . $e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            $deleteQuery = "DELETE FROM blog WHERE id = ?";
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
            throw new ModelException("Error deleting blog: " . $e->getMessage());
        }
    }

    public function getAllBlogs()
    {
        try {
            $selectQuery = "SELECT blog.*, user.username as author_name FROM blog LEFT JOIN user ON blog.user_id = user.id ORDER BY blog.created_at DESC";
            $result = $this->conn->query($selectQuery);
            
            if (!$result) {
                throw new ModelException("Error in getting result: " . $this->conn->error);
            }
            
            $blogs = [];
            while ($row = $result->fetch_assoc()) {
                $blogs[] = $row;
            }
            
            return $blogs;
        } catch (\Exception $e) {
            throw new ModelException("Error reading blogs: " . $e->getMessage());
        }
    }

    public function searchBlogs($query)
    {
        try {
            $searchTerm = "%" . $query . "%";
            $selectQuery = "SELECT blog.*, user.username as author_name FROM blog LEFT JOIN user ON blog.user_id = user.id WHERE blog.title LIKE ? OR user.username LIKE ? ORDER BY blog.created_at DESC LIMIT 20";
            $prepStmt = $this->conn->prepare($selectQuery);
            $prepStmt->bind_param("ss", $searchTerm, $searchTerm);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            $result = $prepStmt->get_result();
            $blogs = [];
            while ($row = $result->fetch_assoc()) {
                $blogs[] = $row;
            }
            
            return $blogs;
        } catch (\Exception $e) {
            throw new ModelException("Error searching blogs: " . $e->getMessage());
        }
    }

    public function getBlogsByUserId($userId)
    {
        try {
            $selectQuery = "SELECT * FROM blog WHERE user_id = ? ORDER BY created_at DESC";
            $prepStmt = $this->conn->prepare($selectQuery);
            $prepStmt->bind_param("i", $userId);
            
            if (!$prepStmt->execute()) {
                throw new ModelException("Execution failed: " . $prepStmt->error);
            }
            
            $result = $prepStmt->get_result();
            if (!$result) {
                throw new ModelException("Error in getting result: " . $prepStmt->error);
            }
            
            $blogs = [];
            while ($row = $result->fetch_assoc()) {
                $blogs[] = $row;
            }
            
            return $blogs;
        } catch (\Exception $e) {
            throw new ModelException("Error reading user blogs: " . $e->getMessage());
        }
    }
}