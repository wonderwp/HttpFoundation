<?php

namespace WonderWp\Component\HttpFoundation;

class Result implements \JsonSerializable
{
    /**
     * The result code (based on http codes)
     * @var int
     */
    protected $code;
    /**
     * Result data
     * @var string[]
     */
    protected $data = [];

    /**
     * @param int $code
     * @param array $data
     *
     * @codeCoverageIgnore
     */
    public function __construct($code, $data = [])
    {
        $this->code = $code;
        $this->data = $data;
    }

    /**
     * @codeCoverageIgnore
     * @return int
     */
    public function getCode()
    {
        return $this->code;
    }

    /**
     * @codeCoverageIgnore
     *
     * @param int $code
     */
    public function setCode($code)
    {
        $this->code = $code;
    }

    /**
     * @param string $key
     *
     * @return mixed|null
     */
    public function getData($key = '')
    {
        if ($key !== '' && $key !== null) {
            return isset($this->data[$key]) ? $this->data[$key] : null;
        } else {
            return $this->data;
        }
    }

    /**
     * @codeCoverageIgnore
     *
     * @param array $data
     */
    public function setData($data)
    {
        $this->data = $data;
    }

    /**
     * @param array $newData
     *
     * @return $this
     */
    public function addData(array $newData)
    {
        $this->data = $this->data + $newData;

        return $this;
    }

    /** @inheritdoc */
    public function jsonSerialize(): mixed
    {
        $vars = get_object_vars($this);

        return $vars;
    }

    /** "<", ">", "&" and quotes are never emitted raw; invalid UTF-8 becomes U+FFFD instead of an empty body. */
    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR;

    /**
     * @return string
     */
    public function __toString()
    {
        return json_encode($this, self::JSON_FLAGS) ?: '{}';
    }

    public function toArray()
    {
        return json_decode((string) $this, true) ?? [];
    }
}
