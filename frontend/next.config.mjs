/** @type {import("next").NextConfig} */
const config = {
  output: "standalone", // small server for the Docker image
  poweredByHeader: false,
};

export default config;
