const path = require('path')

module.exports = {
  entry: {
    bolddocserver: path.resolve(__dirname, 'src', 'main.js'),
    'admin-settings': path.resolve(__dirname, 'src', 'admin-settings.js'),
    launch: path.resolve(__dirname, 'src', 'launch.js'),
  },

  output: {
    path: path.resolve(__dirname, 'js'),
    filename: '[name].js',
    clean: true,
  },

  mode: 'production',
  devtool: false,
}
