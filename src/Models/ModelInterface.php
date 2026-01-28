<?php

namespace Aaditya\Cms\Models;

interface ModelInterface
{
    /**
     * Create a new record
     * @param array<string, mixed> $data
     */
    public function create(array $data);

    /**
     * Read a record by ID
     * @param int|string $id
     */
    public function read($id);

    /**
     * Update a record by ID
     * @param int|string $id
     * @param array<string, mixed> $data
     */
    public function update($id, array $data);

    /**
     * Delete a record by ID
     * @param int|string $id
     */
    public function delete($id);
}
