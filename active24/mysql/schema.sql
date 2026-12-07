-- Run in drift_academy. Does not drop or modify existing tables.
CREATE TABLE IF NOT EXISTS da_records (
  record_key VARBINARY(200) NOT NULL PRIMARY KEY,
  etag CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  payload LONGBLOB NOT NULL,
  updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)
) ENGINE=InnoDB;
