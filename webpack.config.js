const path = require('path')
const webpackConfig = require('@nextcloud/webpack-vue-config')

webpackConfig.entry = {
    bolddocserver: path.join(__dirname, 'src', 'main.js'),
    'admin-settings': path.join(__dirname, 'src', 'admin-settings.js'),
    launch: path.join(__dirname, 'src', 'launch.js'),
}

module.exports = webpackConfig